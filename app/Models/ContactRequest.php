<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContactRequest extends Model {
 protected $fillable=['type','name','email','phone','company','subject','message','status'];
}
