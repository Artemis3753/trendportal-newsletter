// 일정표(Code.gs): 메일 링크 서명, 입력 정리, 자동 완료, 고정 일정, 다시 보낸 일정의 합치기.
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const { ROOT, load, plain } = require('./load');

const vector = JSON.parse(fs.readFileSync(path.join(ROOT, 'tests/fixtures/done_link.json'), 'utf8'));

// Utilities.formatDate 가짜. 코드가 쓰는 세 가지 모양만 만든다
function formatDate(date, timeZone, format) {
  const parts = Object.fromEntries(
    new Intl.DateTimeFormat('en-CA', {
      timeZone, hourCycle: 'h23',
      year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit',
    }).formatToParts(date).map(p => [p.type, p.value]));
  const day = `${parts.year}-${parts.month}-${parts.day}`;
  if (format === 'yyyy-MM-dd') return day;
  if (format === 'u') return String(new Date(`${day}T00:00:00Z`).getUTCDay() || 7);
  return `${day}T${parts.hour}:${parts.minute}:${parts.second}+09:00`;
}

/** now = 가짜 현재 시각. 기본값은 한국 시간 2026-10-20(화) 00:30 — UTC로는 아직 10/19다 */
function schedule(now = '2026-10-19T15:30:00Z') {
  const at = Date.parse(now);
  class FakeDate extends Date {
    constructor(...args) { super(...(args.length ? args : [at])); }
    static now() { return at; }
  }
  return load('transis/apps-script/Code.gs', {
    Date: FakeDate,
    Utilities: {
      formatDate,
      // Apps Script는 바이트를 -128~127로 돌려준다
      computeHmacSha256Signature: (msg, key) => Array.from(new Int8Array(crypto.createHmac('sha256', key).update(msg).digest())),
    },
    PropertiesService: { getScriptProperties: () => ({ getProperty: () => vector.token }) },
    LockService: { getScriptLock: () => ({ waitLock() {}, releaseLock() {} }) },
    ContentService: {
      MimeType: { JSON: 'json' },
      createTextOutput: text => ({ setMimeType: () => JSON.parse(text) }),
    },
  });
}

test('signs the done link the same way transis.py does', () => {
  // transis.py 쪽 테스트도 같은 fixture를 쓴다. 어느 한쪽이 바뀌면 메일의 완료 링크가 깨진다
  assert.equal(schedule().sign_(`done:${vector.no}`), vector.sig);
});

test('a signature cannot be reused for another number or action', () => {
  const gs = schedule();
  assert.equal(gs.checkSig_(`done:${vector.no}`, vector.sig), true);
  assert.equal(gs.checkSig_(`done:${vector.no + 1}`, vector.sig), false);
  assert.equal(gs.checkSig_(`undo:${vector.no}`, vector.sig), false);
  assert.equal(gs.checkSig_(`done:${vector.no}`, ''), false);
  assert.equal(gs.checkSig_(`done:${vector.no}`, undefined), false);
});

test('clean_ trims text and takes only the fields a sender may set', () => {
  const out = plain(schedule().clean_({ key: ' k ', type: 'upload', title: 3, brand: null, tentative: 'TRUE', no: 9, done: true, removed: true }));
  assert.deepEqual(out, {
    key: 'k', type: 'upload', brand: '', title: '3', date: '', time: '', source: '', payer: '', amount: '', tentative: true,
  });
});

const open = over => ({ no: 1, key: 'k', type: 'upload', date: '', done: false, ...over });

test('auto done: yesterday is done and today is not, by Korea time', () => {
  const items = [open({ date: '2026-10-19' }), open({ date: '2026-10-20' })];
  assert.equal(schedule().autoDone_(items), 1);
  assert.deepEqual(items.map(i => i.done), [true, false]);
  assert.equal(items[0].doneBy, '자동(날짜 지남)');
});

test('auto done: payments wait ninety days', () => {
  const items = [open({ type: 'pay', date: '2026-07-22' }), open({ type: 'pay', date: '2026-07-23' })];
  schedule().autoDone_(items);
  assert.deepEqual(items.map(i => i.done), [true, false]);
  assert.equal(items[0].doneBy, '자동(입금일 석 달 지남)');
});

test('auto done: leaves reopened, removed, finished and undated items alone', () => {
  const items = [
    open({ date: '2026-01-01', keepOpen: true }),
    open({ date: '2026-01-01', removed: true }),
    open({ date: '2026-01-01', done: true, doneBy: '사람' }),
    open(),
  ];
  assert.equal(schedule().autoDone_(items), 0);
  assert.equal(items[2].doneBy, '사람');
});

const fixedDates = items => plain(items).filter(i => i.key.startsWith('fixed-')).map(i => i.date);

test('fixed items: adds the Fridays within two weeks, numbered after the highest', () => {
  const items = [open({ no: 7 })];
  schedule().addFixed_(items);
  assert.deepEqual(fixedDates(items), ['2026-10-23', '2026-10-30']);
  assert.deepEqual(plain(items).map(i => i.no), [7, 8, 9]);

  const onFriday = [];
  schedule('2026-10-23T03:00:00Z').addFixed_(onFriday);
  assert.deepEqual(fixedDates(onFriday), ['2026-10-23', '2026-10-30']);
});

test('fixed items: no duplicates, and a removed week does not come back', () => {
  const gs = schedule();
  const items = [open({ key: 'fixed-weekly-2026-10-23', removed: true })];
  gs.addFixed_(items);
  gs.addFixed_(items);
  assert.deepEqual(plain(items).map(i => i.key), ['fixed-weekly-2026-10-23', 'fixed-weekly-2026-10-30']);
});

// ── doPost 합치기: 시트를 읽고 쓰는 함수만 메모리 배열로 바꿔 끼운다 ──

function sheet() {
  const gs = schedule();
  let rows = [];
  Object.assign(gs, {
    readItems_: () => structuredClone(rows),
    writeItems_: items => { rows = plain(items); },
    getMeta_: () => '',
    setMeta_() {},
    getQueue_: () => [],
    addChanges_() {},
    notifyPush_() {},
    addFixed_() {},
    publicData_: () => ({}),
  });
  return {
    gs,
    post: (items, token = vector.token) => plain(gs.doPost({ postData: { contents: JSON.stringify({ token, items }) } })),
    row: (n = 0) => rows[n],
    count: () => rows.length,
  };
}

const mail = over => ({ key: 't1', type: 'upload', title: '가짜 일정', date: '2027-03-01', ...over });

test('merge: a date changed by hand survives while the mail repeats the old one', () => {
  const s = sheet();
  s.post([mail()]);
  s.gs.setWhen(1, '2027-03-05', '');
  s.post([mail()]);
  assert.equal(s.row().date, '2027-03-05');
  assert.equal(s.row().manual, true);
  assert.equal(s.count(), 1);
});

test('merge: a new date in the mail wins over the hand edit', () => {
  const s = sheet();
  s.post([mail()]);
  s.gs.setWhen(1, '2027-03-05', '');
  s.post([mail({ date: '2027-03-09' })]);
  assert.equal(s.row().date, '2027-03-09');
  assert.equal(s.row().manual, false);
  assert.equal(s.row().mailDate, '');
});

test('merge: an auto-finished item reopens for a new date, one a person finished stays done', () => {
  const s = sheet();
  s.post([mail({ date: '2026-10-01' }), mail({ key: 't2' })]);
  assert.equal(s.row().done, true);
  s.gs.markDone(2, true, '사람');

  s.post([mail(), mail({ key: 't2', date: '2027-04-01' })]);
  assert.equal(s.row(0).done, false);
  assert.equal(s.row(1).done, true);
  assert.equal(s.row(1).doneBy, '사람');
});

test('merge: removed items stay removed, and cancellations only touch known open items', () => {
  const s = sheet();
  s.post([mail()]);
  s.gs.markDone(1, true, '사람');
  s.gs.removeItem(1, true);
  s.post([mail()]);
  assert.equal(s.row().removed, true);

  s.post([mail({ key: 't2' }), mail({ key: 'unknown', cancelled: true })]);
  s.post([mail({ key: 't2', cancelled: true })]);
  assert.equal(s.count(), 2);
  assert.equal(s.row(1).removed, true);
  assert.equal(s.row(1).doneBy, '트란시스(취소)');
});

test('merge: a bad item is reported without losing the good ones', () => {
  const s = sheet();
  const out = s.post([mail({ date: '3/1' }), mail({ key: '' }), mail({ key: 't2', type: 'other' }), mail({ key: 't3' })]);
  assert.equal(out.ok, false);
  assert.equal(out.errors.length, 3);
  assert.equal(s.count(), 1);
  assert.equal(s.row().key, 't3');
});

test('merge: a wrong token writes nothing', () => {
  const s = sheet();
  assert.equal(s.post([mail()], 'wrong').error, 'bad token');
  assert.equal(s.count(), 0);
});
