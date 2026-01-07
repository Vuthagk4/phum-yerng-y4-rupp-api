<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use App\Models\Category;

class CategoryController extends Controller
{
    public function store(Request $request){
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

       $category = Category::create($request->all());
       return response()->json([
              'message' => 'Category created successfully',
       ],200);
    }

    public function update(Request $request, $id){
        $cate = Category::find($id);

        if(!$cate){
            return response()->json([
                'message' => 'Product not found'
            ],404);
        }
        $cate->update($request->all());
        return response()->json([
            'status' => true,
            'message' => $cate
        ],200);
    }

    public function index(){
        $categories = Category::with(['products' => function ($query) {
        $query->select('id', 'name', 'description', 'price', 'image', 'is_featured', 'category_id');
    }])->get();

    $featuredProducts = Product::where('is_featured', 1)
        ->select('id', 'name', 'description', 'price', 'image')
        ->get();

    return response()->json([
        'success' => true,
        'categories' => $categories,
        'featuredProducts' => $featuredProducts,
    ], 200);
    }

    public function destroy($id){
        $cate = Category::find($id);
        if(!$cate){
            return response()->json([
                'message' => 'Category not found'
            ],404);
        }
        $cate->delete();
        return response()->json([
            'status' => true,
            'message' => 'Category deleted successfully'
        ],200);
    }
}
