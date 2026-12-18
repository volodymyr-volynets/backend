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

use Object\ActiveRecord;

class ClearanceLevelsAR extends ActiveRecord
{
    /**
     * @var string
     */
    public string $object_table_class = ClearanceLevels::class;

    /**
     * @var array
     */
    public array $object_table_pk = ['sm_secclearlevel_id'];

    /**
     * Clearance Level #
     *
     *
     *
     * {domain{clearance_level_id}}
     *
     * @var int|null Domain: clearance_level_id Type: smallint
     */
    public int|null $sm_secclearlevel_id = null {
        get => $this->sm_secclearlevel_id;
        set {
            $this->setFullPkAndFilledColumn('sm_secclearlevel_id', $value);
            $this->sm_secclearlevel_id = $value;
        }
    }

    /**
     * Code
     *
     *
     *
     * {domain{code}}
     *
     * @var string|null Domain: code Type: varchar
     */
    public string|null $sm_secclearlevel_code = null {
        get => $this->sm_secclearlevel_code;
        set {
            $this->setFullPkAndFilledColumn('sm_secclearlevel_code', $value);
            $this->sm_secclearlevel_code = $value;
        }
    }

    /**
     * Name
     *
     *
     *
     * {domain{name}}
     *
     * @var string|null Domain: name Type: varchar
     */
    public string|null $sm_secclearlevel_name = null {
        get => $this->sm_secclearlevel_name;
        set {
            $this->setFullPkAndFilledColumn('sm_secclearlevel_name', $value);
            $this->sm_secclearlevel_name = $value;
        }
    }

    /**
     * Parent #
     *
     *
     *
     * {domain{clearance_level_id}}
     *
     * @var int|null Domain: clearance_level_id Type: smallint
     */
    public int|null $sm_secclearlevel_parent_sm_secclearlevel_id = null {
        get => $this->sm_secclearlevel_parent_sm_secclearlevel_id;
        set {
            $this->setFullPkAndFilledColumn('sm_secclearlevel_parent_sm_secclearlevel_id', $value);
            $this->sm_secclearlevel_parent_sm_secclearlevel_id = $value;
        }
    }

    /**
     * Inactive
     *
     *
     *
     *
     *
     * @var int|null Type: boolean
     */
    public int|null $sm_secclearlevel_inactive = 0 {
        get => $this->sm_secclearlevel_inactive;
        set {
            $this->setFullPkAndFilledColumn('sm_secclearlevel_inactive', $value);
            $this->sm_secclearlevel_inactive = $value;
        }
    }
}
