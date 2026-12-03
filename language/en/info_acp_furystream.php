<?php
/**
 * FuryStream Video extension for phpBB. English ACP language file.
 *
 * @package furystream/video
 * @license MIT
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, array(
	'ACP_FURYSTREAM_TITLE'			=> 'FuryStream',
	'ACP_FURYSTREAM_SETTINGS'		=> 'Settings',
	'ACP_FURYSTREAM_VIDEOS'			=> 'My videos',
	'LOG_FURYSTREAM_SETTINGS'		=> '<strong>Changed FuryStream settings</strong>',

	'ACP_FURYSTREAM_INTRO'			=> 'Members embed a video with <code>[fs]FILEID[/fs]</code> or <code>[fury]FILEID[/fury]</code>. This needs no API key.',
	'ACP_FURYSTREAM_KEY_TITLE'		=> 'Optional API key',
	'ACP_FURYSTREAM_KEY_EXPLAIN'	=> 'A read-only key (starts with <code>fsk_</code>) lets you browse your videos here. It is stored on the server and never shown on forum pages. Leave the field empty to keep the current key.',
	'ACP_FURYSTREAM_KEY'			=> 'API key',
	'ACP_FURYSTREAM_KEY_CURRENT'	=> 'Current key',
	'ACP_FURYSTREAM_KEY_NONE'		=> 'No key saved',
	'ACP_FURYSTREAM_KEY_REMOVE'		=> 'Remove the saved key',
	'ACP_FURYSTREAM_KEY_INVALID'	=> 'That does not look like a FuryStream API key. Keys start with “fsk_”.',
	'ACP_FURYSTREAM_SAVED'			=> 'Settings saved.',

	'ACP_FURYSTREAM_NEEDS_KEY'		=> 'Add an API key in the settings to see your videos here.',
	'ACP_FURYSTREAM_FETCH_FAILED'	=> 'Your videos could not be loaded: %s',
	'ACP_FURYSTREAM_SEARCH'			=> 'Search by title',
	'ACP_FURYSTREAM_NO_VIDEOS'		=> 'No videos found.',
	'ACP_FURYSTREAM_COL_TITLE'		=> 'Title',
	'ACP_FURYSTREAM_COL_ID'			=> 'File ID',
	'ACP_FURYSTREAM_COL_STATUS'		=> 'Status',
	'ACP_FURYSTREAM_COL_VIEWS'		=> 'Views',
	'ACP_FURYSTREAM_COL_DURATION'	=> 'Length',
	'ACP_FURYSTREAM_COL_BBCODE'		=> 'BBCode',
	'ACP_FURYSTREAM_NEXT'			=> 'Next page',
));
