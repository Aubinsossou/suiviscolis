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
Artisan::command('kinderschatz:livreur', function () {
 $name=$this->ask('Nom du livreur'); $email=$this->ask('Adresse e-mail');
 if (!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || User::where('email',$email)->exists()) { $this->error('Nom ou adresse invalide, ou adresse déjà utilisée.'); return 1; }
 $password=$this->secret('Mot de passe initial (12 caractères minimum)'); if(strlen((string)$password)<12){$this->error('Mot de passe trop court.');return 1;}
 $user=new User(['name'=>$name,'email'=>$email,'password'=>$password]);$user->role='driver';$user->save();$this->info('Compte livreur créé.');return 0;
})->purpose('Créer un compte livreur');
Artisan::command('kinderschatz:employe', function () {
 $name=$this->ask('Nom de l’employé'); $email=$this->ask('Adresse e-mail');
 if (!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || User::where('email',$email)->exists()) { $this->error('Nom ou adresse invalide, ou adresse déjà utilisée.'); return 1; }
 $password=$this->secret('Mot de passe initial (12 caractères minimum)'); if(strlen((string)$password)<12){$this->error('Mot de passe trop court.');return 1;}
 $user=new User(['name'=>$name,'email'=>$email,'password'=>$password]);$user->role='employee';$user->save();$this->info('Compte employé créé.');return 0;
})->purpose('Créer un compte employé');
Artisan::command('kinderschatz:backup', function () {
 $connection=\Illuminate\Support\Facades\DB::connection();
 if($connection->getDriverName()!=='sqlite' || $connection->getDatabaseName()===':memory:') { $this->error('Cette commande prend uniquement en charge une base SQLite sur disque.'); return 1; }
 $directory=storage_path('app/private/backups');
 if(!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)){ $this->error('Impossible de créer le dossier privé de sauvegarde.'); return 1; }
 $path=$directory.DIRECTORY_SEPARATOR.'kinderschatz-'.now('UTC')->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sqlite';
 try { $pdo=$connection->getPdo();$pdo->exec('VACUUM INTO '.$pdo->quote($path)); if(PHP_OS_FAMILY!=='Windows') chmod($path,0600); $this->info('Sauvegarde locale créée : '.$path);$this->warn('Prévoir une copie chiffrée hors site et tester régulièrement la restauration.'); return 0; }
 catch(\Throwable $e){report($e);$this->error('La sauvegarde a échoué. Consultez les journaux du serveur.');return 1;}
})->purpose('Créer une sauvegarde locale cohérente de la base SQLite');
Artisan::command('arkonago:backup', function () { return $this->call('kinderschatz:backup'); })->purpose('Créer une sauvegarde locale de la base SQLite');
