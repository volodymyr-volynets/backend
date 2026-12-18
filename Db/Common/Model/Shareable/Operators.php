<?php

/*
 * This file is part of Numbers Framework.
 *
 * (c) Volodymyr Volynets <volodymyr.volynets@gmail.com>
 *
 * This source file is subject to the Apache 2.0 license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Numbers\Backend\Db\Common\Model\Shareable;

use Object\Data;

class Operators extends Data
{
    public $module_code = 'SM';
    public $title = 'S/M Shareable Operators';
    public $column_key = 'sm_shareoperator_code';
    public $column_prefix = 'sm_shareoperator_';
    public $columns = [
        'sm_shareoperator_code' => ['name' => 'Field Type', 'domain' => 'group_code'],
        'sm_shareoperator_name' => ['name' => 'Name', 'type' => 'text'],
        'sm_shareoperator_order' => ['name' => 'Order', 'type' => 'order'],
    ];
    public $data = [
        '=' => ['sm_shareoperator_name' => 'Equal', 'sm_shareoperator_order' => 1000],
        '<>' => ['sm_shareoperator_name' => 'Not Equal', 'sm_shareoperator_order' => 1100],
        '>' => ['sm_shareoperator_name' => 'Greater Then', 'sm_shareoperator_order' => 1200],
        '>=' => ['sm_shareoperator_name' => 'Greater or Equal', 'sm_shareoperator_order' => 1300],
        '<' => ['sm_shareoperator_name' => 'Less Than', 'sm_shareoperator_order' => 1400],
        '<=' => ['sm_shareoperator_name' => 'Less or Equal', 'sm_shareoperator_order' => 1500],
        'IN' => ['sm_shareoperator_name' => 'In', 'sm_shareoperator_order' => 1600],
        'NOT IN' => ['sm_shareoperator_name' => 'Not In', 'sm_shareoperator_order' => 1700],
        'ILIKE' => ['sm_shareoperator_name' => 'Contains', 'sm_shareoperator_order' => 1800],
        'NOT ILIKE' => ['sm_shareoperator_name' => 'Not Contains', 'sm_shareoperator_order' => 1810],
        'ILIKE%' => ['sm_shareoperator_name' => 'Starts With', 'sm_shareoperator_order' => 1900],
        '%ILIKE' => ['sm_shareoperator_name' => 'Ends With', 'sm_shareoperator_order' => 2000],
        'IS NULL' => ['sm_shareoperator_name' => 'Is Null', 'sm_shareoperator_order' => 2100],
        'IS NOT NULL' => ['sm_shareoperator_name' => 'Is Not Null', 'sm_shareoperator_order' => 2200],
        'BETWEEN' => ['sm_shareoperator_name' => 'Between', 'sm_shareoperator_order' => 2300],
        'MATCH' => ['sm_shareoperator_name' => 'Matches', 'sm_shareoperator_order' => 2400],
    ];
}
