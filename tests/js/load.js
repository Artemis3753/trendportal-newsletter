// Apps Script(.gs)와 피그마 플러그인은 require할 수 없는 파일이라, 분리된 실행 공간(vm)에서 통째로 돌린다.
// MailApp·figma 같은 바깥 객체는 테스트가 가짜를 만들어 그 공간에 넣어 준다.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const ROOT = path.resolve(__dirname, '../..');

function load(file, globals) {
  const context = vm.createContext(globals);
  vm.runInContext(fs.readFileSync(path.join(ROOT, file), 'utf8'), context, { filename: file });
  // 함수 선언은 context의 속성이 되지만 const는 아니라서, const는 run('이름')으로 꺼낸다
  context.run = code => vm.runInContext(code, context);
  return context;
}

// 다른 실행 공간에서 만든 객체·배열은 deepStrictEqual이 다른 것으로 보므로 이쪽 것으로 옮긴다
const plain = value => JSON.parse(JSON.stringify(value));

// 알고 있지만 아직 고치지 않은 버그. 통과해 버리면(=고쳐지면) 실패해서 일반 테스트로 옮기게 한다
const expectedFailure = (name, fn) =>
  test(`expected failure: ${name}`, () => assert.throws(fn, assert.AssertionError));

module.exports = { ROOT, load, plain, expectedFailure };
