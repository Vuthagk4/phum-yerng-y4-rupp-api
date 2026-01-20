<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function store(Request $request)
    {
        $imagePath = null;
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric',
            'image' => 'nullable|image',
            'is_featured' => 'boolean', // Standardized key (lowercase)
            'category_id' => 'required|exists:categories,id',
        ]);

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imagePath = Storage::disk('public')->put('products', $image);
        }

        $product = Product::create([
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'image' => $imagePath,
            'is_featured' => $request->boolean('is_featured', false), // Standardized, default false
            'category_id' => $request->category_id,
        ]);

        return response()->json([
            'message' => 'Product created successfully',
            'product' => $product
        ], 201); // Use 201 for creation
    }

    // Get all products with their categories (including full details like description)
    public function index()
    {
        $categories = Category::with(['products' => function ($query) {
            // Include 'description' for full details in categories products
            $query->select('id', 'name', 'description', 'price', 'image', 'is_featured', 'category_id');
        }])->latest()->get(['id', 'name']);

        // Map categories with full product details (standardized keys)
        $categories = $categories->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'products' => $category->products->map(function ($product) {
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'description' => $product->description, // Now included
                        'price' => $product->price,
                        'image' => $product->image ? asset('storage/' . $product->image) : null,
                        'is_featured' => $product->is_featured, // Standardized key (lowercase)
                    ];
                })
            ];
        });

        // Get featured products (already includes description)
        $featuredProducts = Product::where('is_featured', true)
            ->limit(5)
            ->get(['id', 'name', 'description', 'price', 'image']);

        $featuredProducts = $featuredProducts->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'image' => $product->image ? asset('storage/' . $product->image) : null,
            ];
        });

        return response()->json([
            'success' => true,
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
        ], 200);
    }

    // Get products by category id (including description)
    public function getProductByCate(Request $request, $cateId)
{
    $category = Category::find($cateId);
    if (!$category) {
        return response()->json([
            'message' => 'Category not found'
        ], 404);
    }

    // Get per page from request (default to 10)
    $perPage = $request->get('per_page', 10);

    // Paginate the products query with select
    $paginator = $category->products()
        ->select(['id', 'name', 'description', 'price', 'image', 'is_featured', 'category_id'])
        ->paginate($perPage);

    // Map the paginated collection to the desired format
    $products = $paginator->getCollection()->map(function ($product) {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'image' => $product->image ? asset('storage/' . $product->image) : null,
            'is_featured' => $product->is_featured,
        ];
    });

    // Update the paginator's collection with the mapped items
    $paginator->setCollection($products);

    return response()->json([
        'success' => true,
        'category' => $category->name,
        'products' => $paginator,  // This includes pagination metadata (current_page, last_page, etc.)
    ], 200);
}

    public function search(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'min_price' => 'nullable|numeric', // Allow nullable for optional filters
            'max_price' => 'nullable|numeric',
        ]);

        $name = $request->name;
        $min_price = $request->min_price;
        $max_price = $request->max_price;

        $query = Product::where('name', 'like', '%' . $name . '%');

        if ($min_price !== null) {
            $query->where('price', '>=', $min_price);
        }

        if ($max_price !== null) {
            $query->where('price', '<=', $max_price);
        }

        $products = $query->get(['id', 'name', 'description', 'price', 'image']);
        $products = $products->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'image' => $product->image ? asset('storage/' . $product->image) : null,
            ];
        });

        return response()->json([
            'success' => true,
            'products' => $products
        ], 200);
    }
}