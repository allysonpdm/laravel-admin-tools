<?php

namespace Grupo3RN\AdminToolsLibrary\Http\Controllers;

use Illuminate\View\View;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Controller que renderiza a view com ferramentas administrativas.
 *
 * @package Grupo3RN\AdminToolsLibrary\Http\Controllers
 */
class ToolsViewController
{
    /**
     * Retorna a view principal com ferramentas.
     *
     * @param ToolRegistry $registry
     * @return View
     */
    public function index(ToolRegistry $registry): View
    {
        $tools = $registry->all()
            ->enabled()
            ->sortBy('name');

        return view('admin-tools::tools.index', [
            'tools' => $tools,
            'count' => $tools->count(),
        ]);
    }
}
