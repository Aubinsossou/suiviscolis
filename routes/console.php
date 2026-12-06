<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
Artisan::command('kinderschatz:admin', function () {
 $email = $this->ask('Adresse e-mail de l’administrateur');
 if (!filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) { $this->error('Adresse invalide ou déjà utilisée.'); return 1; }
 $password = $this->secret('Mot de passe (12 caractères minimum)');
 if (strlen((string) $password) < 12) { $this->error('Mot de passe trop court.'); return 1; }
 $user = new User(['name'=>'Administrateur','email'=>$email,'password'=>$password]); $user->is_admin = true; $user->save();
 $this->info('Compte administrateur créé.'); return 0;
})->purpose('Créer un compte administrateur');
