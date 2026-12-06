<?php

namespace App\Http\Controllers;

use App\Models\Game;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The TV screen: a web page, plus the JSON state the page and the tvOS app
 * load whenever Reverb says the game changed.
 */
class DisplayController extends Controller
{
    public function show(): View
    {
        return view('display', ['state' => Game::current()->displayState()]);
    }

    public function state(): JsonResponse
    {
        return response()->json(Game::current()->displayState());
    }

    public function qr(): Response
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(400, 1), new SvgImageBackEnd));

        return response($writer->writeString(route('join')), 200, ['Content-Type' => 'image/svg+xml']);
    }
}
