<?php
/**
 * FuryStream Video extension for phpBB.
 *
 * @package furystream/video
 * @license MIT
 */

namespace furystream\video\migrations;

class install_acp_module extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['furystream_video_version']);
	}

	static public function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('furystream_video_version', '1.0.1')),
			array('config.add', array('furystream_list_size', 25)),
			array('config_text.add', array('furystream_api_key', '')),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_FURYSTREAM_TITLE')),
			array('module.add', array('acp', 'ACP_FURYSTREAM_TITLE', array(
				'module_basename' => '\furystream\video\acp\main_module',
				'modes' => array('settings', 'videos'),
			))),
		);
	}
}
