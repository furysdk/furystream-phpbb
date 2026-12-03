<?php
/**
 * FuryStream Video extension for phpBB.
 *
 * @package furystream/video
 * @license MIT
 */

namespace furystream\video\acp;

class main_info
{
	public function module()
	{
		return array(
			'filename' => '\furystream\video\acp\main_module',
			'title' => 'ACP_FURYSTREAM_TITLE',
			'modes' => array(
				'settings' => array(
					'title' => 'ACP_FURYSTREAM_SETTINGS',
					'auth' => 'ext_furystream/video && acl_a_board',
					'cat' => array('ACP_FURYSTREAM_TITLE'),
				),
				'videos' => array(
					'title' => 'ACP_FURYSTREAM_VIDEOS',
					'auth' => 'ext_furystream/video && acl_a_board',
					'cat' => array('ACP_FURYSTREAM_TITLE'),
				),
			),
		);
	}
}
