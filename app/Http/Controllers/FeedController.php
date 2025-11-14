<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostLike;
use App\Models\User;
use App\Models\UserRalation;
use Illuminate\Http\Request;
use Intervention\Image\Facades\Image;

class FeedController extends Controller
{
    private $loggedUser;

    public function __construct()
    {
        $this->middleware('auth:api');
        $this->loggedUser = auth()->user();
    }

    public function create(Request $request)
    {
        $array = ['error' => ''];

        $type = $request->input('type');
        $body = $request->input('body');
        $photo = $request->file('photo');

        $allowedTypes = ['image/png', 'image/jpg', 'image/jpeg'];

        if ($type) {
            switch ($type) {
                case 'text':
                    if (!$body) {
                        $array['error'] = 'Texto não enviado!';
                        return $array;
                    }
                    break;                
                case 'photo':
                    if ($photo) {
                        if (in_array($photo->getClientMimeType(), $allowedTypes)) {

                            $filename = md5(time().rand(0,9999)) . '.' . $photo->extension();

                            $destPath = public_path('/media/uploads');

                            $img = Image::make($photo->path())
                                ->resize(800, null, function($constraint) {
                                    $constraint->aspectRatio();   
                                })
                                ->save($destPath . '/' . $filename);

                            $body = $filename;

                        } else {
                            $array['error'] = 'Arquivo não suportado!';
                            return $array;
                        }
                    } else {
                        $array['error'] = 'Arquivo não enviado!';
                        return $array;
                    }
                    break;
                default:
                    $array['error'] = 'Tipo de postagem inexistente!';
                    return $array;
                    break;    
            }

            if ($body) {
                $newPost = new Post();
                $newPost->id_user = $this->loggedUser['id'];
                $newPost->type = $type;
                $newPost->created_at = date('Y-m-d H:i:s');
                $newPost->body = $body;
                $newPost->save();   
            }

        } else {
            $array['error'] = 'Dados não enviados!';
            return $array;
        }

        return $array;
    }

    public function read(Request $request)
    {
        $array = ['error' => ''];

        $page = intval($request->input('page'));
        $perPage = 2;

        // 1. Pegar a lista de usuários que EU sigo (incluindo Eu mesmo)
        $users = [];
        $userList = UserRalation::where('user_from', $this->loggedUser['id'])->get(); 
        foreach ($userList as $user) {
            $users[] = $user['user_to'];
        }
        $users[] = $this->loggedUser['id'];

        // 2. Pegar os posts dessa galera ORDENADO PELA DATA DESC;
        //    TOTAL de Posts
        //    QTDE de Pages
        //        
        $postList = Post::whereIn('id_user', $users)
            ->orderBy('created_at', 'desc')
            ->offset($page * $perPage)
            ->limit($perPage)
            ->get();

        $total = Post::whereIn('id_user', $users)->count();
        $pageCount = ceil($total / $perPage);

        // 3. Preencher as informações adicionais
        $posts = $this->_postListToObject($postList, $this->loggedUser['id']);

        
        $array['posts'] = $posts;
        $array['pageCount'] = $pageCount;
        $array['currentPage'] = $page;

        return $array;
    }

    public function userFeed(Request $request, $id = false)
    {
        $array = ['error' => ''];

        $id = ($id == false) ? $this->loggedUser['id'] : intval($id);

        $page = intval($request->input('page'));
        $perPage = 2;

        // 2. Pegar os posts dessa galera ORDENADO PELA DATA DESC;
        //    TOTAL de Posts
        //    QTDE de Pages
        //
        $postList = Post::where('id_user', $id)
            ->orderBy('created_at', 'desc')
            ->offset($page * $perPage)
            ->limit($perPage)
            ->get();

        $total = Post::where('id_user', $id)->count();
        $pageCount = ceil($total / $perPage);

        // Preencher as informaões adicionais
        $posts = $this->_postListToObject($postList, $this->loggedUser['id']);

        
        $array['posts'] = $posts;
        $array['pageCount'] = $pageCount;
        $array['currentPage'] = $page;

        return $array;
    }

    private function _postListToObject($postList, $loggedId)
    {
        
        foreach ($postList as $postKey => $postItem) {
            
            // Verificar se o Post é meu
            $postList[$postKey]['mine'] = false;
            if ($postItem['id_user'] == $loggedId) {
                $postList[$postKey]['mine'] = true;
            } 

            // Validar se Post é photo - acertar url
            if ($postItem['type'] == 'photo') {
                $postItem['body'] = url('media/uploads/'.$postItem['body']);
            }

            // Preencher informações de usuário
            $userInfo = User::find($postItem['id_user']);
            $userInfo['avatar'] = url('media/avatars/'.$userInfo['avatar']);
            $userInfo['cover'] = url('media/covers/'.$userInfo['cover']);
            $postList[$postKey]['user'] = $userInfo;

            // Preencher informações de like
            $likes = PostLike::where('id_post', $postItem['id'])->count();
            $postList[$postKey]['likeCount'] = $likes;

            $isLiked = PostLike::where('id_post', $postItem['id'])
                ->where('id_user', $loggedId)
                ->count();
            $postList[$postKey]['liked'] = ($isLiked > 0) ? true : false;

            // Preencher informações de comments
            $comments = PostComment::where('id_post', $postItem['id'])->get();
            foreach ($comments as $commentKey => $comment) {
                $userComment = User::find($comment['id_user']);
                $userComment['avatar'] = url('media/avatars/'.$userComment['avatar']);
                $userComment['cover'] = url('media/covers/'.$userComment['cover']);
                $comments[$commentKey]['user'] = $userComment;
            }

            $postList[$postKey]['comments'] = $comments;
        }
        
        return $postList;
    }

    public function userPhotos(Request $request, $id = false)
    {
        $array = ['error' => ''];

        $id = ($id == false) ? $this->loggedUser['id'] : intval($id);

        $page = intval($request->input('page'));
        $perPage = 2;

        // 2. Pegar as FOTOS dessa galera ORDENADO PELA DATA DESC;
        //    TOTAL de Posts
        //    QTDE de Pages
        //
        $postList = Post::where('id_user', $id)
            ->where('type', 'photo')
            ->orderBy('created_at', 'desc')
            ->offset($page * $perPage)
            ->limit($perPage)
            ->get();

        $total = Post::where('id_user', $id)->where('type', 'photo')->count();
        $pageCount = ceil($total / $perPage);

        // Preencher as informaões adicionais
        $posts = $this->_postListToObject($postList, $this->loggedUser['id']);

        
        $array['posts'] = $posts;
        $array['pageCount'] = $pageCount;
        $array['currentPage'] = $page;

        return $array;
    }
}
