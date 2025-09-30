<?php
class AnnonceList implements \JsonSerializable
{
  use \Nx\RestAPI\Traits\AnnonceList {
    _nx_sqlForList as __nx_sqlForList;
    _nx_sqlForDelete as __nx_sqlForDelete;
    _nx_sqlForUpdate as __nx_sqlForUpdate;
    _nx_sqlForCreate as __nx_sqlForCreate;
    _nx_sqlForGet as __nx_sqlForGet;
  }

  /**
   * @access_level: 0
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
    return self::__nx_sqlForCreate($params);
  }

  /**
   * @access_level: 0
   **/
  protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
  {
    return self::__nx_sqlForGet($id, $params, $acl_condition);
  }

  protected function _nx_hide(array $vars)
  {
    if (empty($vars['member_until']) || ($vars['member_until'] < date('Y-m-d'))) {

      $limit_date = date('Y-m-d', strtotime("+7 day", strtotime($vars['member_until'])));

      if (date('Y-m-d') < $limit_date) {
        $vars['sub_state'] = 'grace';
      } else {
        $vars['sub_state'] = 'expired';
      }
    } else {
      $vars['sub_state'] = 'active';
    }

    if ($vars['sub_state'] == 'expired') {
      $vars['max_annonces'] = 5;
      $vars['active_plan'] = 0;
    }

    return $vars;
  }
}
