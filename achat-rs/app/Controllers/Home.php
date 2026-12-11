<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('welcome_message');
    }

    public function stock(): string
    {
        return view('stock/index', [
            'title' => 'Stock',
            'stocks' => (new \App\Models\StocksModel())->getStock(),
        ]);
    }
}
