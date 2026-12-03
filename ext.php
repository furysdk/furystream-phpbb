<?php
/**
 * FuryStream Video extension for phpBB.
 *
 * @package furystream/video
 * @license MIT
 */

namespace furystream\video;

class ext extends \phpbb\extension\base
{
	/**
	 * Only phpBB 3.3+ on PHP 7.1.3+ can enable this extension.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.0', '>=')
			&& version_compare(PHP_VERSION, '7.1.3', '>=');
	}
}
