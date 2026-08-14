<?php

namespace AdminToolsLibrary\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Controller que retorna lista de ferramentas em JSON.
 *
 * @package AdminToolsLibrary\Http\Controllers
 */
class ToolsListController
{
    /**
     * Retorna lista de ferramentas como JSON.
     *
     * @param ToolRegistry $registry
     * @param Request $request
     * @return JsonResponse
     */
    public function list(ToolRegistry $registry, Request $request): JsonResponse
    {
        $tools = $registry->all()->enabled();

        // Filtrar por package (opcional)
        if ($request->has('package')) {
            $tools = $tools->byPackage($request->get('package'));
        }

        return response()->json([
            'data' => $tools->map(fn($tool) => $tool->toArray())->values(),
            'count' => $tools->count(),
        ]);
    }
}
