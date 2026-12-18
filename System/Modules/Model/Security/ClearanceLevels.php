<?php

/*
 * This file is part of Numbers Framework.
 *
 * (c) Volodymyr Volynets <volodymyr.volynets@gmail.com>
 *
 * This source file is subject to the Apache 2.0 license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Numbers\Backend\System\Modules\Model\Security;

use Helper\Tree;
use Object\Table;

class ClearanceLevels extends Table
{
    public $db_link;
    public $db_link_flag;
    public $module_code = 'SM';
    public $title = 'S/M Clearance Levels';
    public $name = 'sm_clearance_levels';
    public $pk = ['sm_secclearlevel_id'];
    public $tenant = false;
    public $orderby = ['sm_secclearlevel_id' => SORT_ASC];
    public $limit;
    public $column_prefix = 'sm_secclearlevel_';
    public $columns = [
        'sm_secclearlevel_id' => ['name' => 'Clearance Level #', 'domain' => 'clearance_level_id'],
        'sm_secclearlevel_code' => ['name' => 'Code', 'domain' => 'code'],
        'sm_secclearlevel_name' => ['name' => 'Name', 'domain' => 'name'],
        'sm_secclearlevel_parent_sm_secclearlevel_id' => ['name' => 'Parent #', 'domain' => 'clearance_level_id', 'null' => true],
        'sm_secclearlevel_inactive' => ['name' => 'Inactive', 'type' => 'boolean'],
    ];
    public $constraints = [
        'sm_clearance_levels_pk' => ['type' => 'pk', 'columns' => ['sm_secclearlevel_id']],
        'sm_secclearlevel_code_un' => ['type' => 'unique', 'columns' => ['sm_secclearlevel_code']],
        'sm_secclearlevel_parent_sm_secclearlevel_id_fk' => [
            'type' => 'fk',
            'columns' => ['sm_secclearlevel_parent_sm_secclearlevel_id'],
            'foreign_model' => '\Numbers\Backend\System\Modules\Model\Security\ClearanceLevels',
            'foreign_columns' => ['sm_secclearlevel_id']
        ]
    ];
    public $history = false;
    public $audit = false;
    public $optimistic_lock = false;
    public $options_map = [
        'sm_secclearlevel_name' => 'name',
        'sm_secclearlevel_parent_sm_secclearlevel_id' => 'parent',
        'sm_secclearlevel_inactive' => 'inactive',
        'sm_secclearlevel_id' => 'id_suffixed',
    ];
    public $options_active = [
        'sm_secclearlevel_inactive' => 0,
    ];
    public $engine = [
        'MySQLi' => 'InnoDB'
    ];

    public $cache = true;
    public $cache_tags = [];
    public $cache_memory = false;

    public $data_asset = [
        'classification' => 'public',
        'protection' => 0,
        'scope' => 'global'
    ];

    /**
     * A list of parent options
     *
     * @param array $options
     * @return array
     */
    public function optionsGrouped($options = [])
    {
        $result = [];
        $data = Tree::convertByParent($this->options(), 'parent');
        Tree::convertTreeToOptionsMulti($data, 0, [
            'name_field' => 'name',
            'i18n' => true
        ], $result);
        return $result;
    }
}
