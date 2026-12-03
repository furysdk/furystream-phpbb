<?php
/**
 * FuryStream Video extension for phpBB.
 *
 * Adds the [fs] and [fury] BBCodes, removes them again on uninstall.
 *
 * @package furystream/video
 * @license MIT
 */

namespace furystream\video\migrations;

use furystream\video\util\embed;

class install_bbcodes extends \phpbb\db\migration\migration
{
	/** @var string[] tag => helpline */
	protected $tags = array(
		'fs' => 'FuryStream video: [fs]FILEID[/fs]',
		'fury' => 'FuryStream video: [fury]FILEID[/fury]',
	);

	public function effectively_installed()
	{
		$sql = 'SELECT bbcode_id FROM ' . $this->table_prefix . "bbcodes
			WHERE bbcode_tag = 'fs'";
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row !== false;
	}

	static public function depends_on()
	{
		return array('\furystream\video\migrations\install_acp_module');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'add_bbcodes'))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'remove_bbcodes'))),
		);
	}

	public function add_bbcodes()
	{
		$table = $this->table_prefix . 'bbcodes';

		foreach ($this->tags as $tag => $helpline)
		{
			$sql = 'SELECT bbcode_id FROM ' . $table . "
				WHERE bbcode_tag = '" . $this->db->sql_escape($tag) . "'";
			$result = $this->db->sql_query_limit($sql, 1);
			$exists = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			if ($exists)
			{
				continue;
			}

			// Custom BBCode ids start after the core ones (NUM_CORE_BBCODES = 12).
			$sql = 'SELECT MAX(bbcode_id) AS max_id FROM ' . $table;
			$result = $this->db->sql_query($sql);
			$max_id = (int) $this->db->sql_fetchfield('max_id');
			$this->db->sql_freeresult($result);
			$bbcode_id = max(NUM_CORE_BBCODES, $max_id) + 1;

			// {IDENTIFIER} only matches letters, digits, "-" and "_".
			$row = array(
				'bbcode_id' => $bbcode_id,
				'bbcode_tag' => $tag,
				'bbcode_helpline' => $helpline,
				'display_on_posting' => 1,
				'bbcode_match' => '[' . $tag . ']{IDENTIFIER}[/' . $tag . ']',
				'bbcode_tpl' => embed::bbcode_template(),
				'first_pass_match' => '',
				'first_pass_replace' => '',
				'second_pass_match' => '',
				'second_pass_replace' => '',
			);
			$this->db->sql_query('INSERT INTO ' . $table . ' ' . $this->db->sql_build_array('INSERT', $row));
		}

		$this->refresh_text_formatter();
	}

	public function remove_bbcodes()
	{
		$tags = array_map(array($this->db, 'sql_escape'), array_keys($this->tags));
		$this->db->sql_query('DELETE FROM ' . $this->table_prefix . "bbcodes
			WHERE bbcode_tag IN ('" . implode("', '", $tags) . "')");

		$this->refresh_text_formatter();
	}

	protected function refresh_text_formatter()
	{
		$this->cache->destroy('sql', $this->table_prefix . 'bbcodes');
		if ($this->container->has('text_formatter.cache'))
		{
			$this->container->get('text_formatter.cache')->invalidate();
		}
	}
}
