<?php

namespace App\Controller\Admin;

use App\Entity\PurchaseOrder;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

class PurchaseOrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PurchaseOrder::class;
    }
}
