<?php
namespace App\Http\Controllers;
use App\Models\Note;
use App\Notes\NoteAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
class Member2Controller {
 private function fail(int $status,string $message,array $extra=[]): never {throw new HttpResponseException(response()->json(['error'=>$message]+$extra,$status));}
 private function userData($u): ?array {return $u?['id'=>$u->id,'display_name'=>$u->name,'verified'=>$u->hasVerifiedEmail()]:null;}
 public function session(Request $r){return response()->json(['user'=>$this->userData($r->user()),'demo'=>false,'csrf'=>csrf_token()])->header('Cache-Control','no-store');}
 private function get(Request $r,string $id,bool $write=false): Note {$q=Note::where('user_id',$r->user()->id)->whereKey($id);if($write)$q->lockForUpdate();$n=$q->first();if(!$n)$this->fail(404,'Note not found.');return $n;}
 private function unlocked(Request $r, Note $n): void {app(NoteAccess::class)->assertUnlocked($r,(string)$n->id);}
 private function data(Note $n, bool $reveal=false): array {$locked=$n->noteLock()->exists();$redact=$locked&&!$reveal;return ['id'=>$n->id,'user_id'=>$n->user_id,'title'=>$redact?'':$n->title,'content'=>$redact?'':$n->content,'version'=>$n->version,'created_at'=>$n->created_at->toISOString(),'updated_at'=>$n->updated_at->toISOString(),'locked'=>$locked,'pinned_at'=>$n->pinned_at?->toISOString(),'shared'=>false,'images'=>$redact?[]:$n->images()->get()->map(fn($i)=>['id'=>$i->id,'name'=>$i->name,'url'=>"/member2/api/notes/{$n->id}/images/{$i->id}"])->all()];}
 private function version(Request $r,Note $n): void {$v=$r->validate(['version'=>'required|integer|min:1']);if((int)$v['version']!==$n->version)$this->fail(409,'The server has a newer version.',['current'=>$this->data($n,true)]);}
 private function text(Request $r): array {$v=$r->validate(['title'=>'present|nullable|string|max:200','content'=>'present|nullable|string|max:100000']);return ['title'=>$v['title']??'','content'=>$v['content']??''];}
 public function index(Request $r){return response()->json(Note::where('user_id',$r->user()->id)->latest('updated_at')->get()->map(fn($n)=>$this->data($n)))->header('Cache-Control','no-store');}
 public function show(Request $r,string $id){$n=$this->get($r,$id);$this->unlocked($r,$n);return response()->json($this->data($n,true))->header('Cache-Control','no-store');}
 public function create(Request $r){$v=$r->validate(['id'=>'required|uuid','version'=>'required|integer|in:0']);$text=$this->text($r);return DB::transaction(function()use($r,$v,$text){$existing=Note::whereKey($v['id'])->lockForUpdate()->first();if($existing){if((int)$existing->user_id!==(int)$r->user()->id)$this->fail(404,'Note not found.');$this->unlocked($r,$existing);if($existing->title===$text['title']&&$existing->content===$text['content'])return $this->data($existing,true);$this->fail(409,'Note already exists.',['current'=>$this->data($existing,true)]);}$n=Note::create($text+['id'=>$v['id'],'user_id'=>$r->user()->id,'version'=>1]);return $this->data($n,true);});}
 public function update(Request $r,string $id){$text=$this->text($r);return DB::transaction(function()use($r,$id,$text){$n=$this->get($r,$id,true);$this->unlocked($r,$n);$this->version($r,$n);$n->fill($text);$n->version++;$n->save();return $this->data($n,true);});}
 public function destroy(Request $r,string $id){$paths=DB::transaction(function()use($r,$id){$n=$this->get($r,$id,true);$this->unlocked($r,$n);$this->version($r,$n);$paths=$n->images()->pluck('path')->all();$n->delete();return $paths;});Storage::disk('local')->delete($paths);return ['deleted'=>true];}
 public function upload(Request $r,string $id){$r->validate(['image'=>'required|file|image|mimes:jpeg,png,webp|max:5120']);$file=$r->file('image');$path=null;try{return DB::transaction(function()use($r,$id,$file,&$path){$n=$this->get($r,$id,true);$this->unlocked($r,$n);$this->version($r,$n);$path=$file->store('member2-images','local');if(!$path)$this->fail(500,'Image storage failed.');$n->images()->create(['name'=>Str::limit(basename($file->getClientOriginalName()),200,''),'path'=>$path,'mime'=>$file->getMimeType()]);$n->version++;$n->save();return $this->data($n,true);});}catch(\Throwable $e){if($path)Storage::disk('local')->delete($path);throw $e;}}
 public function image(Request $r,string $id,string $image){$n=$this->get($r,$id);$this->unlocked($r,$n);$i=$n->images()->findOrFail($image);abort_unless(Storage::disk('local')->exists($i->path),404);return response()->file(Storage::disk('local')->path($i->path),['Content-Type'=>$i->mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);}
 public function removeImage(Request $r,string $id,string $image){[$result,$path]=DB::transaction(function()use($r,$id,$image){$n=$this->get($r,$id,true);$this->unlocked($r,$n);$this->version($r,$n);$i=$n->images()->findOrFail($image);$path=$i->path;$i->delete();$n->version++;$n->save();return [$this->data($n,true),$path];});Storage::disk('local')->delete($path);return $result;}
}
