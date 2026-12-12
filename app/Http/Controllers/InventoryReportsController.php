<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InventoryReportsController extends Controller
{
    public function index()
    {
        return view('inventory.dashboard');
    }
}
