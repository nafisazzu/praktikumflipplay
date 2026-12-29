<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Koleksi media bersifat pribadi: hanya pemilik akun yang boleh
     * melihat / menambah / menghapus isinya.
     */
    public function manageCollection(User $authUser, User $owner): Response
    {
        return $authUser->is($owner)
            ? Response::allow()
            : Response::deny('Anda hanya boleh mengakses koleksi milik sendiri');
    }
}
