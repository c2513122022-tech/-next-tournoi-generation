<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;use Illuminate\Support\Facades\{Auth,Hash};use App\Models\User;
class AccountController extends Controller {
public function login(Request $r){$d=$r->validate(['email'=>'required|email','password'=>'required']);if(!Auth::attempt($d))return back()->withErrors(['email'=>'Identifiants incorrects']);$r->session()->regenerate();return redirect('/');}
public function register(Request $r){$d=$r->validate(['name'=>'required|max:100','email'=>'required|email|unique:users','password'=>'required|min:8|confirmed']);$d['password']=Hash::make($d['password']);Auth::login(User::create($d));$r->session()->regenerate();return redirect('/');}
public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/connexion');}}
