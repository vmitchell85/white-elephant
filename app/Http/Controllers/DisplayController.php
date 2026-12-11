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
    public function show(Game $game): View
    {
        return view('display', ['state' => $game->displayState()]);
    }

    public function state(Game $game): JsonResponse
    {
        return response()->json($game->displayState());
    }

    public function qr(Game $game): Response
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(400, 1), new SvgImageBackEnd));

        return response($writer->writeString(route('join', $game)), 200, ['Content-Type' => 'image/svg+xml']);
    }
}
