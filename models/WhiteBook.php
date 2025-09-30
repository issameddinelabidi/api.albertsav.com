<?php
class WhiteBook implements \JsonSerializable
{
  use \Nx\RestAPI\Traits\WhiteBook {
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
   * @access_level: 0
   **/
  protected static function _nx_sqlForDelete(&$id, array $acl_condition = array())
  {
    return self::__nx_sqlForDelete($id, $acl_condition);
  }

  /**
   * @access_level: 0
   **/
  protected static function _nx_sqlForUpdate($id, array  &$params, array $acl_condition = array())
  {
    return self::__nx_sqlForUpdate($id, $params, $acl_condition);
  }

  /**
   * @access_level: 0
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

    if (!empty($vars['files'])) {
      $db = \Nx\DI::get('db');

      $files_list = $vars['files'];
      $vars['files_list'] = $db->query("SELECT file_name, url FROM file WHERE id IN ($files_list)")->fetchAll(PDO::FETCH_ASSOC);
    }

    if (!empty($vars['content'])) {

      $vars['content'] = nl2br($vars['content']);
    }

    return $vars;
  }
}
