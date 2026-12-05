<?php
/**
 * FuryStream Video extension for phpBB.
 *
 * Pure PHP helper (no phpBB calls) for id validation and embed markup.
 *
 * @package furystream/video
 * @license MIT
 */

namespace furystream\video\util;

class embed
{
	/** Constants live here and nowhere else. */
	const API_BASE = 'https://api.furystream.com/api/v1';
	const EMBED_BASE = 'https://furystream.com';

	/** Same id pattern the platform uses (base62, exactly 12 chars). */
	const ID_PATTERN = '/\A[A-Za-z0-9]{12}\z/';

	/**
	 * @param mixed $id
	 * @return bool
	 */
	public static function is_valid_id($id)
	{
		return is_string($id) && preg_match(self::ID_PATTERN, $id) === 1;
	}

	/**
	 * Returns the id when valid, otherwise an empty string.
	 *
	 * @param mixed $id
	 * @return string
	 */
	public static function clean_id($id)
	{
		if (!is_string($id))
		{
			return '';
		}
		$id = trim($id);

		return self::is_valid_id($id) ? $id : '';
	}

	/**
	 * Player URL for a file id ('' when the id is invalid).
	 *
	 * @param string $id
	 * @return string
	 */
	public static function embed_url($id)
	{
		$id = self::clean_id($id);

		return $id === '' ? '' : self::EMBED_BASE . '/embed/player?file=' . rawurlencode($id);
	}

	/**
	 * The official iframe ('' when the id is invalid).
	 *
	 * @param string $id
	 * @return string
	 */
	public static function iframe($id)
	{
		$url = self::embed_url($id);

		return $url === '' ? '' : self::iframe_for_src($url);
	}

	/**
	 * The official script + <fury-player> tag ('' when the id is invalid).
	 *
	 * @param string $id
	 * @return string
	 */
	public static function player_tag($id)
	{
		$id = self::clean_id($id);
		if ($id === '')
		{
			return '';
		}

		return '<script src="' . self::e(self::EMBED_BASE . '/player/embed.js') . '" async></script>'
			. '<fury-player file="' . self::e($id) . '"></fury-player>';
	}

	/**
	 * Text a member types in a post.
	 *
	 * @param string $id
	 * @return string
	 */
	public static function bbcode($id)
	{
		$id = self::clean_id($id);

		return $id === '' ? '' : '[fs]' . $id . '[/fs]';
	}

	/**
	 * Template stored for the custom BBCode. phpBB fills {IDENTIFIER}
	 * (only letters, digits, "-" and "_" can match) at render time.
	 *
	 * @return string
	 */
	public static function bbcode_template()
	{
		return self::iframe_for_src(self::EMBED_BASE . '/embed/player?file={IDENTIFIER}');
	}

	/**
	 * Reference renderer for [fs]ID[/fs] and [fury]ID[/fury]. phpBB renders
	 * the real thing; this mirrors it for tests and other PHP callers.
	 * Anything that is not a valid id is left as plain escaped text.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function render_bbcode($text)
	{
		$parts = preg_split('#\[(fs|fury)\]([^\[\]]*)\[/\1\]#i', (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE);
		$out = '';
		for ($i = 0, $n = count($parts); $i < $n; $i += 3)
		{
			$out .= self::e($parts[$i]);
			if (isset($parts[$i + 2]))
			{
				$html = self::iframe($parts[$i + 2]);
				$out .= $html !== '' ? $html : self::e('[' . $parts[$i + 1] . ']' . $parts[$i + 2] . '[/' . $parts[$i + 1] . ']');
			}
		}

		return $out;
	}

	/**
	 * Escape for an HTML text node or a double-quoted attribute.
	 *
	 * @param string $value
	 * @return string
	 */
	public static function e($value)
	{
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	/**
	 * @param string $src Already URL-safe; escaped here for the attribute,
	 *                    except the literal {IDENTIFIER} placeholder braces.
	 * @return string
	 */
	private static function iframe_for_src($src)
	{
		return '<iframe src="' . self::e($src) . '"'
			. ' allow="autoplay; fullscreen; picture-in-picture; encrypted-media"'
			. ' allowfullscreen loading="lazy" referrerpolicy="origin"'
			. ' style="border:0;width:100%;aspect-ratio:16/9;display:block;max-width:100%;background:#000 url(data:image/svg+xml,%3Csvg%20xmlns=%27http://www.w3.org/2000/svg%27%20viewBox=%270%200%2050%2050%27%3E%3Ccircle%20cx=%2725%27%20cy=%2725%27%20r=%2720%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-opacity=%27.25%27%20stroke-width=%274%27/%3E%3Cpath%20d=%27M25%205a20%2020%200%200%201%2020%2020%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-width=%274%27%20stroke-linecap=%27round%27%3E%3CanimateTransform%20attributeName=%27transform%27%20type=%27rotate%27%20from=%270%2025%2025%27%20to=%27360%2025%2025%27%20dur=%27.8s%27%20repeatCount=%27indefinite%27/%3E%3C/path%3E%3C/svg%3E) center/44px no-repeat"></iframe>';
	}
}
