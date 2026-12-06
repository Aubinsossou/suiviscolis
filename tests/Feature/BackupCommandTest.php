<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class BackupCommandTest extends TestCase {
 public function test_sqlite_backup_is_consistent_and_contains_test_data(): void {
  $source=tempnam(sys_get_temp_dir(),'ks-backup-test-');$backup=null;
  try {
   $pdo=new \PDO('sqlite:'.$source);$pdo->exec('CREATE TABLE sample (value TEXT)');$pdo->exec("INSERT INTO sample VALUES ('donnee-test')");$pdo=null;
   config(['database.connections.backup_test'=>['driver'=>'sqlite','database'=>$source,'prefix'=>'','foreign_key_constraints'=>true],'database.default'=>'backup_test']);DB::purge('backup_test');
   $this->assertSame(0,Artisan::call('arkonago:backup'));$output=Artisan::output();$this->assertMatchesRegularExpression('/Sauvegarde locale créée : (.+?\\.sqlite)/u',$output);preg_match('/Sauvegarde locale créée : (.+?\\.sqlite)/u',$output,$matches);$backup=trim($matches[1]);
   $this->assertSame(realpath(storage_path('app/private/backups')),realpath(dirname($backup)));$copy=new \PDO('sqlite:'.$backup);$this->assertSame('donnee-test',$copy->query('SELECT value FROM sample')->fetchColumn());$this->assertSame('ok',$copy->query('PRAGMA integrity_check')->fetchColumn());$copy=null;
  }finally{DB::disconnect('backup_test');if($backup && is_file($backup) && realpath(dirname($backup))===realpath(storage_path('app/private/backups'))) unlink($backup);if(is_file($source)) unlink($source);}
 }
}
