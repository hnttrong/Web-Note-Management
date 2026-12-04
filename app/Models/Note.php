<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Note extends Model {
 public $incrementing=false;
 protected $keyType='string';
 protected $fillable=['id','user_id','title','content','version'];
 public function noteLock(){return $this->hasOne(NoteLock::class);}
 protected function casts(): array {return ['version'=>'integer','pinned_at'=>'datetime'];}
 public function images(){return $this->hasMany(NoteImage::class);}
}
