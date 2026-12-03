<?php
/**
 * FuryStream Video extension for phpBB.
 *
 * @package furystream/video
 * @license MIT
 */

namespace furystream\video\acp;

use furystream\video\util\api;
use furystream\video\util\embed;

class main_module
{
	public $u_action;
	public $tpl_name;
	public $page_title;

	public function main($id, $mode)
	{
		global $phpbb_container;

		/** @var \phpbb\language\language $language */
		$language = $phpbb_container->get('language');
		$language->add_lang(array('common', 'info_acp_furystream'), 'furystream/video');

		$this->tpl_name = 'acp_furystream_body';
		$this->page_title = $language->lang($mode === 'videos' ? 'ACP_FURYSTREAM_VIDEOS' : 'ACP_FURYSTREAM_SETTINGS');

		if ($mode === 'videos')
		{
			$this->videos($phpbb_container);
		}
		else
		{
			$this->settings($phpbb_container);
		}
	}

	protected function settings($container)
	{
		$language = $container->get('language');
		$request = $container->get('request');
		$template = $container->get('template');
		$config_text = $container->get('config_text');
		$user = $container->get('user');

		add_form_key('furystream_settings');
		$errors = array();
		$saved = false;
		$key = (string) $config_text->get('furystream_api_key');

		if ($request->is_set_post('submit'))
		{
			if (!check_form_key('furystream_settings'))
			{
				$errors[] = $language->lang('FORM_INVALID');
			}
			else
			{
				$new_key = trim($request->variable('furystream_api_key', '', true));
				if ($request->variable('furystream_remove_key', 0))
				{
					$key = '';
				}
				else if ($new_key !== '')
				{
					if (preg_match('/\Afsk_[A-Za-z0-9_-]{8,200}\z/', $new_key))
					{
						$key = $new_key;
					}
					else
					{
						$errors[] = $language->lang('ACP_FURYSTREAM_KEY_INVALID');
					}
				}

				if (!$errors)
				{
					$config_text->set('furystream_api_key', $key);
					$container->get('log')->add('admin', $user->data['user_id'], $user->ip, 'LOG_FURYSTREAM_SETTINGS');
					$saved = true;
				}
			}
		}

		$template->assign_vars(array(
			'S_FURYSTREAM_SETTINGS' => true,
			'S_ERROR' => (bool) $errors,
			'ERROR_MSG' => implode('<br />', $errors),
			'S_FURYSTREAM_SAVED' => $saved,
			'S_FURYSTREAM_HAS_KEY' => $key !== '',
			'FURYSTREAM_KEY_MASKED' => $this->mask($key),
			'U_ACTION' => $this->u_action,
		));
	}

	protected function videos($container)
	{
		$language = $container->get('language');
		$request = $container->get('request');
		$template = $container->get('template');
		$config = $container->get('config');
		$key = (string) $container->get('config_text')->get('furystream_api_key');

		$template->assign_vars(array(
			'S_FURYSTREAM_VIDEOS' => true,
			'S_FURYSTREAM_HAS_KEY' => $key !== '',
			'U_FURYSTREAM_SETTINGS' => str_replace('mode=videos', 'mode=settings', $this->u_action),
			'U_ACTION' => $this->u_action,
		));

		if ($key === '')
		{
			return;
		}

		$q = trim($request->variable('q', '', true));
		$cursor = $request->variable('cursor', '');
		if (!preg_match('/\A[A-Za-z0-9_=.-]{1,512}\z/', $cursor))
		{
			$cursor = '';
		}
		$q = utf8_substr($q, 0, 100);

		$client = new api($key);
		$result = $client->list_files(array(
			'q' => $q,
			'cursor' => $cursor,
			'limit' => max(1, min(100, (int) $config['furystream_list_size'])),
		));

		$template->assign_vars(array('FURYSTREAM_QUERY' => $q));

		if (!$result['ok'])
		{
			$template->assign_vars(array(
				'S_ERROR' => true,
				'ERROR_MSG' => $language->lang('ACP_FURYSTREAM_FETCH_FAILED', embed::e($result['error'])),
			));
			return;
		}

		$files = isset($result['data']['data']) && is_array($result['data']['data']) ? $result['data']['data'] : array();
		foreach ($files as $file)
		{
			$file_id = is_array($file) && isset($file['file_id']) ? embed::clean_id($file['file_id']) : '';
			if ($file_id === '')
			{
				continue;
			}
			$template->assign_block_vars('videos', array(
				'FILE_ID' => embed::e($file_id),
				'TITLE' => embed::e(isset($file['title']) && is_string($file['title']) ? $file['title'] : $file_id),
				'STATUS' => embed::e(isset($file['status']) && is_scalar($file['status']) ? $file['status'] : ''),
				'VIEWS' => isset($file['views_total']) ? (int) $file['views_total'] : 0,
				'DURATION' => $this->duration(isset($file['duration_ms']) ? $file['duration_ms'] : 0),
				'BBCODE' => embed::e(embed::bbcode($file_id)),
			));
		}

		$next = isset($result['data']['next_cursor']) && is_string($result['data']['next_cursor']) ? $result['data']['next_cursor'] : '';
		if ($next !== '' && preg_match('/\A[A-Za-z0-9_=.-]{1,512}\z/', $next))
		{
			$template->assign_var('U_FURYSTREAM_NEXT', embed::e($this->u_action . '&cursor=' . rawurlencode($next) . ($q !== '' ? '&q=' . rawurlencode($q) : '')));
		}
	}

	/**
	 * Show only the prefix and the last four characters of a key.
	 */
	protected function mask($key)
	{
		if ($key === '')
		{
			return '';
		}

		return substr($key, 0, 4) . str_repeat("\xE2\x80\xA2", 8) . substr($key, -4);
	}

	protected function duration($ms)
	{
		$s = max(0, (int) floor(((float) $ms) / 1000));

		return $s >= 3600
			? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60)
			: sprintf('%d:%02d', intdiv($s, 60), $s % 60);
	}
}
