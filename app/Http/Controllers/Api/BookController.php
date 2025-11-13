<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Book;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;


class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Book::with([
            'user:id,name',
            'categories:id,name'
            ])
            ->paginate(10);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();
        
        // Atribui o user_id do usuário autenticado (Requisito 1:N)
        $data['user_id'] = auth()->id(); 

        $book = Book::create($data);

        // Anexa as categorias (Requisito N:N)
        if (isset($data['category_ids'])) {
            $book->categories()->attach($data['category_ids']);
        }

        // Carrega as relações para o retorno
        $book->load('user:id,name', 'categories:id,name');

        return response()->json($book, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Book $book)
    {
        $book->load('user:id,name', 'categories:id,name');
        return response()->json($book,201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBookRequest $request, Book $book)
    {
        if (auth()->id() !== $book->user_id) {
            return response()->json([
                'message' => 'Você não tem permissão para atualizar este livro.'
            ], 403);
        }

        $data = $request->validated();
        
        $book->update($data);

        if (isset($data['category_ids'])) {
            $book->categories()->sync($data['category_ids']);
        }

        $book->load('user:id,name', 'categories:id,name');

        return response()->json([
            'message' => 'Livro atualizado com sucesso!',
            'book' => $book,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book)
    {
        if (auth()->id() !== $book->user_id) {
            return response()->json([
                'message' => 'Você não tem permissão para deletar este livro.'
            ], 403);
        }
        $book->delete();
        
        return response()->json([
            'message' => 'Livro deletado com sucesso!',
            'book_title' => $book->title,
        ], 200);
    
    }
}
