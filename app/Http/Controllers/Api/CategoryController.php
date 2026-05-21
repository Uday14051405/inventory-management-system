<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Repositories\CategoryRepositoryInterface;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class CategoryController extends Controller
{
    use HttpResponses;

    protected CategoryRepositoryInterface $categoryRepo;

    public function __construct(CategoryRepositoryInterface $categoryRepo)
    {
        $this->categoryRepo = $categoryRepo;
    }

    #[OA\Get(
        path: "/categories",
        summary: "Display a listing of categories",
        tags: ["Categories"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\QueryParameter(name: "search", description: "Search categories by name or description", required: false, schema: new OA\Schema(type: "string")),
            new OA\QueryParameter(name: "status", description: "Filter by status", required: false, schema: new OA\Schema(type: "string", enum: ["active", "inactive"])),
            new OA\QueryParameter(name: "sort_by", description: "Sort field", required: false, schema: new OA\Schema(type: "string", default: "created_at")),
            new OA\QueryParameter(name: "sort_order", description: "Sort direction", required: false, schema: new OA\Schema(type: "string", enum: ["asc", "desc"], default: "desc")),
            new OA\QueryParameter(name: "per_page", description: "Items per page", required: false, schema: new OA\Schema(type: "integer", default: 15)),
            new OA\QueryParameter(name: "page", description: "Page number", required: false, schema: new OA\Schema(type: "integer", default: 1))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Categories retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Categories retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_name", type: "string", example: "Electronics"),
                                new OA\Property(property: "description", type: "string", example: "Electronic gadgets and components"),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        )),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Unauthenticated."),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            )
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Category::class);

        $filters = $request->only(['search', 'status', 'sort_by', 'sort_order']);
        $perPage = $request->query('per_page', 15);
        $categories = $this->categoryRepo->searchAndPaginate($filters, $perPage);

        return $this->successResponse(CategoryResource::collection($categories), 'Categories retrieved successfully');
    }

    #[OA\Post(
        path: "/categories",
        summary: "Store a newly created category",
        tags: ["Categories"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["category_name"],
                properties: [
                    new OA\Property(property: "category_name", type: "string", example: "Electronics"),
                    new OA\Property(property: "description", type: "string", example: "Electronic gadgets and components"),
                    new OA\Property(property: "status", type: "string", enum: ["active", "inactive"], default: "active", example: "active")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Category created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Category created successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_name", type: "string", example: "Electronics"),
                                new OA\Property(property: "description", type: "string", example: "Electronic gadgets and components"),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Validation errors occurred"),
                        new OA\Property(property: "errors", type: "object",
                            properties: [
                                new OA\Property(property: "category_name", type: "array", items: new OA\Items(type: "string", example: "The category name has already been taken."))
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "This action is unauthorized."),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            )
        ]
    )]
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        Gate::authorize('create', Category::class);

        $category = $this->categoryRepo->create($request->validated());

        return $this->successResponse(new CategoryResource($category), 'Category created successfully', 201);
    }

    #[OA\Get(
        path: "/categories/{id}",
        summary: "Display the specified category",
        tags: ["Categories"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Category ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Category retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Category retrieved successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_name", type: "string", example: "Electronics"),
                                new OA\Property(property: "description", type: "string", example: "Electronic gadgets and components"),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Category Not Found",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "No query results for model [App\\Models\\Category] 123"),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            )
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $category = $this->categoryRepo->findOrFail($id);

        Gate::authorize('view', $category);

        return $this->successResponse(new CategoryResource($category), 'Category retrieved successfully');
    }

    #[OA\Put(
        path: "/categories/{id}",
        summary: "Update the specified category",
        tags: ["Categories"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Category ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "category_name", type: "string", example: "Electronics and Accessories"),
                    new OA\Property(property: "description", type: "string", example: "Updated description"),
                    new OA\Property(property: "status", type: "string", enum: ["active", "inactive"], example: "active")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Category updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Category updated successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_name", type: "string", example: "Electronics and Accessories"),
                                new OA\Property(property: "description", type: "string", example: "Updated description"),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Validation errors occurred"),
                        new OA\Property(property: "errors", type: "object")
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "This action is unauthorized."),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            )
        ]
    )]
    public function update(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $category = $this->categoryRepo->findOrFail($id);

        Gate::authorize('update', $category);

        $updatedCategory = $this->categoryRepo->update($id, $request->validated());

        return $this->successResponse(new CategoryResource($updatedCategory), 'Category updated successfully');
    }

    #[OA\Delete(
        path: "/categories/{id}",
        summary: "Remove the specified category",
        description: "Only users with admin role can delete a category.",
        tags: ["Categories"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Category ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Category deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Category deleted successfully"),
                        new OA\Property(property: "data", type: "null"),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "This action is unauthorized."),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Category Not Found",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "No query results for model [App\\Models\\Category] 123"),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            )
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $category = $this->categoryRepo->findOrFail($id);

        Gate::authorize('delete', $category);

        $this->categoryRepo->delete($id);

        return $this->successResponse(null, 'Category deleted successfully');
    }
}
