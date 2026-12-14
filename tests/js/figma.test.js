// 피그마 '트란시스 카드뉴스 비서'(code.js): 카드 판별, 어두운 막 지우기, 창 크기.
const assert = require('node:assert/strict');
const test = require('node:test');
const { load, plain, expectedFailure } = require('./load');

const figma = {
  mixed: Symbol('mixed'),
  showUI() {},
  on() {},
  clientStorage: { getAsync: async () => null },
  ui: { show() {}, resize() {}, postMessage() {} },
  currentPage: { selection: [] },
};
const plugin = load('plugins/figma-cardnews-assistant/code.js', { figma, __html__: '' });
const { isCard, isDarkFadePaint, stripDarkFades, clampSize, isSavedSizeValid } =
  plugin.run('({ isCard, isDarkFadePaint, stripDarkFades, clampSize, isSavedSizeValid })');

test('a card is a visible container close to 4:5', () => {
  const node = over => ({ type: 'FRAME', width: 1000, height: 1250, ...over });
  for (const type of ['FRAME', 'GROUP', 'COMPONENT', 'INSTANCE']) assert.equal(isCard(node({ type })), true, type);
  assert.equal(isCard(node({ height: 1201 })), true);
  assert.equal(isCard(node({ height: 1299 })), true);
  assert.equal(isCard(node({ height: 1199 })), false);
  assert.equal(isCard(node({ height: 1301 })), false);
  assert.equal(isCard(node({ type: 'RECTANGLE' })), false);
  assert.equal(isCard(node({ visible: false })), false);
  assert.equal(isCard(node({ width: 0, height: 0 })), false);
});

const stop = (a, v = 0) => ({ color: { r: v, g: v, b: v, a } });
const gradient = (stops, over) => ({ type: 'GRADIENT_LINEAR', gradientStops: stops, ...over });
const fade = gradient([stop(0.8), stop(0)]);
const image = { type: 'IMAGE' };

test('a dark fade goes from near black to transparent', () => {
  assert.equal(isDarkFadePaint(fade), true);
  assert.equal(isDarkFadePaint(gradient([stop(0.8, 0.22), stop(0)])), true);
  // 안 보이는 쪽 색은 따지지 않는다(투명한 흰색으로 사라지는 막)
  assert.equal(isDarkFadePaint(gradient([stop(0.8), stop(0, 1)])), true);
});

test('other paints are not dark fades', () => {
  const cases = {
    'colored': gradient([stop(0.8, 0.5), stop(0)]),
    'never transparent': gradient([stop(0.8), stop(0.5)]),
    'too faint': gradient([stop(0.8), stop(0)], { opacity: 0.3 }),
    'hidden': gradient([stop(0.8), stop(0)], { visible: false }),
    'radial': gradient([stop(0.8), stop(0)], { type: 'GRADIENT_RADIAL' }),
    'one stop': gradient([stop(0.8)]),
    'image': image,
  };
  for (const [name, paint] of Object.entries(cases)) assert.equal(isDarkFadePaint(paint), false, name);
});

const layer = (name, fills, over) => ({ name, type: 'RECTANGLE', visible: true, width: 1000, height: 600, fills, ...over });
const card = layers => ({ width: 1000, height: 1250, findAll: match => layers.filter(match) });

test('hides a layer that is only a fade, and keeps the photo painted under one', () => {
  const only = layer('막', [fade]);
  const mixed = layer('사진', [image, fade]);
  const removed = stripDarkFades(card([only, mixed]));
  assert.deepEqual(plain(removed), [{ layer: '막', how: 'layer' }, { layer: '사진', how: 'paint' }]);
  assert.equal(only.visible, false);
  assert.equal(mixed.visible, true);
  assert.deepEqual(plain(mixed.fills), [image]);
});

test('leaves small decorations, text and mixed fills alone', () => {
  const layers = [
    layer('좁음', [fade], { width: 399 }),
    layer('낮음', [fade], { height: 99 }),
    layer('글자', [fade], { type: 'TEXT' }),
    layer('섞임', figma.mixed),
  ];
  assert.equal(stripDarkFades(card(layers)).length, 0);
  assert.ok(layers.every(l => l.visible));
});

// 막만 칠한 프레임 안에 사진이 들어 있으면, 프레임을 통째로 숨겨 사진까지 사라진다
expectedFailure('a frame with a fade fill stays visible when it holds other layers', () => {
  const wrapper = layer('묶음', [fade], { type: 'FRAME', children: [layer('사진', [image])] });
  stripDarkFades(card([wrapper]));
  assert.equal(wrapper.visible, true);
});

test('window size is clamped and rounded, and a broken saved size is ignored', () => {
  assert.deepEqual(plain(clampSize(100, 100)), { width: 320, height: 400 });
  assert.deepEqual(plain(clampSize(5000, 5000)), { width: 700, height: 900 });
  assert.deepEqual(plain(clampSize(400.4, 500.6)), { width: 400, height: 501 });
  assert.equal(isSavedSizeValid({ width: 400, height: 500 }), true);
  for (const bad of [null, {}, { width: 100, height: 500 }, { width: 400, height: NaN }, { width: '400', height: 500 }]) {
    assert.equal(isSavedSizeValid(bad), false, JSON.stringify(bad));
  }
});
