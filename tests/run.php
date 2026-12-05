<?php
/**
 * Pure-logic tests. Run: php tests/run.php
 */

require __DIR__ . '/../util/embed.php';
require __DIR__ . '/../util/api.php';

use furystream\video\util\api;
use furystream\video\util\embed;

$failed = 0;
$total = 0;

function check($name, $ok)
{
	global $failed, $total;
	$total++;
	if (!$ok)
	{
		$failed++;
		echo "FAIL: $name\n";
	}
}

// id validation
foreach (array('abcDEF123456', 'A1b2C3d4E5f6', 'ZZZZZZZZZZZZ') as $id)
{
	check("valid $id", embed::is_valid_id($id));
}
foreach (array('', 'abc12', str_repeat('a', 13), 'abcdef12345', 'abc def1', "abcdef12\n", 'abc"def1', 'abc-def_1', '<b>abcdef', null, 123456, array()) as $i => $id)
{
	check("invalid #$i", !embed::is_valid_id($id));
}
check('clean_id trims', embed::clean_id("  abcDEF123456 ") === 'abcDEF123456');
check('clean_id rejects', embed::clean_id('x"y') === '');

// iframe
$expected = '<iframe src="https://furystream.com/embed/player?file=abcDEF123456" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen loading="lazy" referrerpolicy="origin" style="border:0;width:100%;aspect-ratio:16/9;display:block;max-width:100%;background:#000 url(data:image/svg+xml,%3Csvg%20xmlns=%27http://www.w3.org/2000/svg%27%20viewBox=%270%200%2050%2050%27%3E%3Ccircle%20cx=%2725%27%20cy=%2725%27%20r=%2720%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-opacity=%27.25%27%20stroke-width=%274%27/%3E%3Cpath%20d=%27M25%205a20%2020%200%200%201%2020%2020%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-width=%274%27%20stroke-linecap=%27round%27%3E%3CanimateTransform%20attributeName=%27transform%27%20type=%27rotate%27%20from=%270%2025%2025%27%20to=%27360%2025%2025%27%20dur=%27.8s%27%20repeatCount=%27indefinite%27/%3E%3C/path%3E%3C/svg%3E) center/44px no-repeat"></iframe>';
check('iframe exact', embed::iframe('abcDEF123456') === $expected);
check('iframe invalid is empty', embed::iframe('"><script>') === '');
check('player tag exact', embed::player_tag('abcDEF123456') === '<script src="https://furystream.com/player/embed.js" async></script><fury-player file="abcDEF123456"></fury-player>');
check('player tag invalid', embed::player_tag('x') === '');
check('bbcode text', embed::bbcode('abcDEF123456') === '[fs]abcDEF123456[/fs]');
check('bbcode invalid', embed::bbcode('a]b') === '');
check('bbcode template placeholder', strpos(embed::bbcode_template(), 'file={IDENTIFIER}"') !== false);

// escaping
check('escape quotes', embed::e('"><\'&') === '&quot;&gt;&lt;&#039;&amp;');

// BBCode rendering
check('render fs', embed::render_bbcode('a [fs]abcDEF123456[/fs] b') === 'a ' . $expected . ' b');
check('render fury', embed::render_bbcode('[fury]abcDEF123456[/fury]') === $expected);
check('render uppercase tag', embed::render_bbcode('[FS]abcDEF123456[/FS]') === $expected);
check('render bad id stays text', embed::render_bbcode('[fs]"onload=x[/fs]') === '[fs]&quot;onload=x[/fs]');
check('render escapes text', embed::render_bbcode('<script>[fs]abcDEF123456[/fs]') === '&lt;script&gt;' . $expected);
check('render mismatched tags', strpos(embed::render_bbcode('[fs]abcDEF123456[/fury]'), '<iframe') === false);

// API client with mocked transport
$calls = array();
$ok = new api('fsk_testkey1234', function ($url, $headers) use (&$calls) {
	$calls[] = array($url, $headers);
	return array(200, '{"data":[{"file_id":"abcDEF123456","title":"T"}],"next_cursor":"c1"}');
});
$r = $ok->list_files(array('q' => 'cat dog', 'limit' => 500, 'cursor' => 'x'));
check('api ok', $r['ok'] && $r['data']['next_cursor'] === 'c1');
check('api url', $calls[0][0] === 'https://api.furystream.com/api/v1/files?q=cat%20dog&cursor=x&limit=100');
check('api bearer header', in_array('Authorization: Bearer fsk_testkey1234', $calls[0][1], true));

$none = new api('', function () { throw new \Exception('must not be called'); });
$r = $none->list_files();
check('api without key makes no call', !$r['ok'] && $r['error'] !== '');

$problem = new api('fsk_testkey1234', function () {
	return array(401, '{"title":"Unauthorized","detail":"Invalid API key."}');
});
$r = $problem->list_files();
check('api problem document', !$r['ok'] && $r['error'] === 'Invalid API key.');

$down = new api('fsk_testkey1234', function () { return array(0, ''); });
$r = $down->list_files();
check('api network failure', !$r['ok'] && strpos($r['error'], 'HTTP 0') !== false);

$boom = new api('fsk_testkey1234', function () { throw new \RuntimeException('secret fsk_testkey1234'); });
$r = $boom->list_files();
check('api exception hidden', !$r['ok'] && strpos($r['error'], 'fsk_') === false);

$junk = new api('fsk_testkey1234', function () { return array(200, 'not json'); });
check('api bad json', !$junk->list_files()['ok']);

$one = new api('fsk_testkey1234', function ($url) use (&$calls) { $calls[] = $url; return array(200, '{"file_id":"abcDEF123456"}'); });
check('get_file rejects bad id', !$one->get_file('../x')['ok']);
check('get_file ok', $one->get_file('abcDEF123456')['ok'] && end($calls) === 'https://api.furystream.com/api/v1/files/abcDEF123456');

echo ($total - $failed) . "/$total passed\n";
exit($failed ? 1 : 0);
