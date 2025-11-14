<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    private $loggedUser;

    public function __construct()
    {
        $this->middleware('auth:api');
        $this->loggedUser = auth()->user();
    }

    public function search(Request $request)
    {
        $array = ['error' => '', 'users' => []];

        $txt = $request->input('txt');

        if (empty($txt)) {
            $array['error'] = 'Digite alguma coisa para buscar.';
            return $array;        
        }         

        // Busca de usuários
        $userList = User::where('name', 'like', '%' . $txt . '%')->get();
        foreach ($userList as $userItem) {
            $array['users'][] = [
                'id' => $userItem['id'],
                'name' => $userItem['name'],
                'avatar' => url('media/avatars/' . $userItem['avatar'])
            ];
        }

        return $array;
    }
}
