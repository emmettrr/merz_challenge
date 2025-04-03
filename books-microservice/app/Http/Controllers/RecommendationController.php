<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function get(Request $request)
    {
        $title = strtolower(trim($request->query('title')));

        $recommendations = [
            'the hobbit' => "If you liked 'The Hobbit', you'll love 'The Lord of the Rings'.",
            '1984' => "If you liked '1984', try 'Brave New World' by Aldous Huxley.",
            'harry potter' => "Check out 'Percy Jackson and the Olympians'.",
        ];

        $recommendation = $recommendations[$title] ?? "We recommend checking out 'The Midnight Library'.";

        return response()->json([
            'recommendation' => $recommendation
        ]);
    }
}