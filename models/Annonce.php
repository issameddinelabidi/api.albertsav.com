<?php
class Annonce implements \JsonSerializable
{
	use \Nx\RestAPI\Traits\Annonce {
		_nx_sqlForList as __nx_sqlForList;
		_nx_sqlForDelete as __nx_sqlForDelete;
		_nx_sqlForUpdate as __nx_sqlForUpdate;
		_nx_sqlForCreate as __nx_sqlForCreate;
		_nx_sqlForGet as __nx_sqlForGet;
	}

	/**
	 * @access_level: 10
	 * @param bool $user
	 **/
	protected static function _nx_sqlForList(array &$params = array())
	{

		return self::__nx_sqlForList($params);
	}

	/**
	 * @access_level: 10
	 **/
	protected static function _nx_sqlForDelete(&$id, array $acl_condition = array())
	{
		return self::__nx_sqlForDelete($id, $acl_condition);
	}

	/**
	 * @access_level: 10
	 **/
	protected static function _nx_sqlForUpdate($id, array  &$params, array $acl_condition = array())
	{
		return self::__nx_sqlForUpdate($id, $params, $acl_condition);
	}

	/**
	 * @access_level: 10
	 **/
	protected static function _nx_sqlForCreate(array  &$params)
	{

		$params['unique_id'] = rand(999, 99999) . '-' . uniqid() . '-' . time() . '-' . uniqid();

		$db = \Nx\DI::get('db');

		$annonces = $db->query("SELECT GROUP_CONCAT(unique_reference) AS ref_list FROM annonces ORDER BY id ASC")->fetch(PDO::FETCH_ASSOC);
		$all_references = explode(',', $annonces['ref_list']);

		$new_ref = rand(10000000, 99999999);

		while (in_array($new_ref, $all_references)) {
			$new_ref = rand(10000000, 99999999);
		}

		$params['unique_reference'] = $new_ref;

		return self::__nx_sqlForCreate($params);
	}

	/**
	 * @access_level: 0
	 **/
	protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
	{
		return self::__nx_sqlForGet($id, $params, $acl_condition);
	}

	//protected function _nx_hide(Array $vars) { return $vars; }


	/**
	 * Update guide state
	 * @access_level: 0
	 * @param string $state State
	 * @return book done or not
	 **/
	public function updateState($state)
	{
		$annonce_id = $this->id;
		$db = \Nx\DI::get('db');

		switch ($state) {
			case 'check-in-done':
			case 'check-out-done':
			case 'cleaning-done':
				$state = $state;
				break;

			default:
				return false;
				break;
		}

		if ($this->guide_state != $state) {
			$db->query("UPDATE annonces SET guide_state='$state' WHERE id=$annonce_id");
		}

		return true;
	}


	/**
	 * get stats for annonce
	 * @access_level: 0
	 * @param string $period Period wanted
	 * @return book done or not
	 **/
	public function getAnnonceStats($period)
	{
		$annonce_id = $this->id;
		$db = \Nx\DI::get('db');

		switch ($period) {
			case 'daily':
				$real_period = date('Y-m-d');
				break;
			case 'weekly':
				$current_date = date('Y-m-d');
				$real_period = date('Y-m-d', strtotime('monday this week', strtotime($current_date)));
				break;
			case 'monthly':
				$real_period = date('Y-m-01');
				break;

			default:
				return false;
				break;
		}

		$start_date = $real_period . ' 00:00:01';

		$get_stats = $db->query("SELECT * FROM annonces_stats WHERE annonce_id='$annonce_id' AND creation_date>='$start_date'")->fetchAll(PDO::FETCH_ASSOC);

		$call_counter = 0;
		$message_counter = 0;
		$event_counter = 0;

		$counter_global = [];

		if (!empty($get_stats)) {
			foreach ($get_stats as $data) {
				switch ($data['type']) {
					case 'call':
						$call_counter++;
						break;

					case 'message':
						$message_counter++;
						break;

					case 'event':
						$event_counter++;
						break;
				}
			}
		}

		$counter_global = [
			'call' => ceil($call_counter*1.2),
			'message' => ceil($message_counter*1.2),
			'event' => $event_counter
		];

		return $counter_global;
	}
}
