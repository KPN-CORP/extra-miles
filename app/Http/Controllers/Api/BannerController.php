<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;

class BannerController extends Controller
{
    /**
     * Slides of the home carousel, in display order. Hidden banners never leave
     * the server, and neither does the raw primary key.
     */
    public function index()
    {
        $banners = Banner::visible()
            ->ordered()
            ->get()
            ->map(fn (Banner $banner) => [
                'id' => $banner->encrypted_id,
                'title' => $banner->title,
                'image' => $banner->image,
                'link_url' => $banner->link_url,
            ]);

        return response()->json($banners);
    }
}
