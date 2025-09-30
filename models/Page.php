<?php
class Page implements \JsonSerializable
{
  use \Nx\RestAPI\Traits\Page {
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
   * @access_level: 100
   **/
  protected static function _nx_sqlForDelete(&$id, array $acl_condition = array())
  {
    return self::__nx_sqlForDelete($id, $acl_condition);
  }

  /**
   * @access_level: 100
   **/
  protected static function _nx_sqlForUpdate($id, array  &$params, array $acl_condition = array())
  {
    // $params['slug_fr'] = APPUP::slug($params['title_fr']);
    // $params['slug_en'] = APPUP::slug($params['title_en']);
    // $params['slug_es'] = APPUP::slug($params['title_es']);
    // $params['slug_ge'] = APPUP::slug($params['title_ge']);
    // $params['slug_it'] = APPUP::slug($params['title_it']);
    // $params['slug_zh'] = APPUP::slug($params['title_zh']);
    
    return self::__nx_sqlForUpdate($id, $params, $acl_condition);
  }

  /**
   * @access_level: 100
   **/
  protected static function _nx_sqlForCreate(array  &$params)
  {
    $params['slug_fr'] = APPUP::slug($params['title_fr']);
    $params['slug_en'] = APPUP::slug($params['title_en']);
    $params['slug_es'] = APPUP::slug($params['title_es']);
    $params['slug_ge'] = APPUP::slug($params['title_ge']);
    $params['slug_it'] = APPUP::slug($params['title_it']);
    $params['slug_zh'] = APPUP::slug($params['title_zh']);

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

    global $__LANG__;

    switch ($__LANG__) {
      case 'fr':
        $vars['title'] = $this->title_fr;
        $vars['slug'] = $this->slug_fr;
        $vars['content'] = $this->content_fr;
        break;

      case 'es':
        $vars['title'] = $this->title_es;
        $vars['slug'] = $this->slug_es;
        $vars['content'] = $this->content_es;
        break;
      default:
        $vars['title'] = $this->title_en;
        $vars['slug'] = $this->slug_en;
        $vars['content'] = $this->content_en;
        break;
    }

    return $vars;
  }
}
