// 트란시스 발신함(Mailer.gs): 누구에게 보낼 수 있는지, 같은 메일이 두 번 나가지 않는지.
const assert = require('node:assert/strict');
const test = require('node:test');
const { load, plain } = require('./load');

const DAY = 86400000;
const NOW = Date.parse('2026-10-19T00:00:00Z');
const TOKEN = 'test-token-not-real';

function mailer({ token = TOKEN, failSend = false } = {}) {
  const props = new Map(token ? [['TOKEN', token]] : []);
  const state = { props, sent: [], locks: 0, failSend };
  class FakeDate extends Date {
    static now() { return NOW; }
  }
  const gs = load('transis/mailer/Mailer.gs', {
    Date: FakeDate,
    PropertiesService: {
      getScriptProperties: () => ({
        getProperty: k => (props.has(k) ? props.get(k) : null),
        setProperty: (k, v) => props.set(k, v),
        deleteProperty: k => props.delete(k),
        getProperties: () => Object.fromEntries(props),
      }),
    },
    LockService: { getScriptLock: () => ({ waitLock: () => state.locks++, releaseLock: () => state.locks-- }) },
    MailApp: {
      sendEmail: mail => {
        if (state.failSend) throw new Error('quota');
        state.sent.push(mail);
      },
      getRemainingDailyQuota: () => 99,
    },
    ContentService: {
      MimeType: { JSON: 'json' },
      createTextOutput: text => ({ setMimeType: () => JSON.parse(text) }),
    },
  });
  state.post = body => plain(gs.doPost({ postData: { contents: typeof body === 'string' ? body : JSON.stringify(body) } }));
  // 허용 주소는 실제 주소라서 테스트에 적지 않고 코드에서 읽는다
  state.to = gs.run('ALLOWED_TO[0]');
  state.bcc = gs.run('ALLOWED_BCC[0]');
  state.mail = over => ({ token: TOKEN, to: state.to, subject: '제목', html: '<p>본문</p>', ...over });
  return state;
}

test('rejects a wrong or missing token, and everything when no token is stored', () => {
  const m = mailer();
  for (const token of ['wrong', '', undefined]) {
    assert.deepEqual(m.post(m.mail({ token })), { ok: false, error: 'bad token' });
  }
  const unset = mailer({ token: null });
  assert.equal(unset.post(unset.mail({ token: undefined })).error, 'bad token');
  assert.equal(m.sent.length + unset.sent.length, 0);
});

test('rejects the whole mail when any recipient is off the allow-list', () => {
  const m = mailer();
  for (const to of ['other@example.com', [m.to, 'other@example.com'], `${m.to},other@example.com`, [], '']) {
    assert.equal(m.post(m.mail({ to })).error, 'to not allowed', JSON.stringify(to));
  }
  assert.equal(m.post(m.mail({ bcc: 'other@example.com' })).error, 'bcc not allowed');
  assert.equal(m.sent.length, 0);
});

test('sends to allowed addresses regardless of case and spaces', () => {
  const m = mailer();
  assert.deepEqual(m.post(m.mail({ to: ` ${m.to.toUpperCase()} `, bcc: [m.bcc], text: '글' })), { ok: true, remaining: 99 });
  assert.deepEqual(plain(m.sent), [{ to: m.to, name: '트란시스', subject: '제목', htmlBody: '<p>본문</p>', body: '글', bcc: m.bcc }]);
});

test('requires a subject, a body and readable JSON', () => {
  const m = mailer();
  assert.equal(m.post(m.mail({ subject: '' })).ok, false);
  assert.equal(m.post(m.mail({ html: '' })).ok, false);
  assert.equal(m.post('{not json').error, 'bad json');
  assert.equal(m.sent.length, 0);
});

test('sends the same id only once', () => {
  const m = mailer();
  m.post(m.mail({ id: 'a' }));
  assert.deepEqual(m.post(m.mail({ id: 'a' })), { ok: true, duplicate: true });
  m.post(m.mail({ id: 'b' }));
  assert.equal(m.sent.length, 2);
  assert.equal(m.locks, 0, 'lock released');
});

test('a failed send is not recorded, so a retry goes through', () => {
  const m = mailer({ failSend: true });
  assert.throws(() => m.post(m.mail({ id: 'a' })), /quota/);
  assert.equal(m.locks, 0, 'lock released');
  m.failSend = false;
  assert.equal(m.post(m.mail({ id: 'a' })).ok, true);
  assert.equal(m.sent.length, 1);
});

test('forgets sent ids after seven days and keeps everything else', () => {
  const m = mailer();
  m.props.set('sent:old', String(NOW - 8 * DAY));
  m.props.set('sent:recent', String(NOW - 6 * DAY));
  m.props.set('OTHER', '1');
  m.post(m.mail({ id: 'new' }));
  assert.deepEqual([...m.props.keys()].sort(), ['OTHER', 'TOKEN', 'sent:new', 'sent:recent']);
});
