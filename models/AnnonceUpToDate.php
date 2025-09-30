<?php
class AnnonceUpToDate implements \JsonSerializable
{
  use \Nx\RestAPI\Traits\AnnonceUpToDate {
    _nx_sqlForList as __nx_sqlForList;
    _nx_sqlForDelete as __nx_sqlForDelete;
    _nx_sqlForUpdate as __nx_sqlForUpdate;
    _nx_sqlForCreate as __nx_sqlForCreate;
    _nx_sqlForGet as __nx_sqlForGet;
  }

  /**
   * @access_level: 10
   **/
  protected static function _nx_sqlForList(array &$params = array())
  {
    return self::__nx_sqlForList($params);
  }


  /**
   * @access_level: 10
   **/
  protected static function _nx_sqlForCreate(array  &$params)
  {

    $db = \Nx\DI::get('db');
    $me = \Nx\DI::get('user');

    $params['user_id'] = $me->id;

    return self::__nx_sqlForCreate($params);
  }

  /**
   * @access_level: 10
   **/
  protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
  {
    return self::__nx_sqlForGet($id, $params, $acl_condition);
  }

  //protected function _nx_hide(Array $vars) { return $vars; }
}
