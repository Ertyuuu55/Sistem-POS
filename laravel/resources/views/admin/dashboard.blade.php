@extends('layouts.app')
@section('content')
<h1 class="text-2xl font-bold">Dashboard Admin</h1>
<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4 mt-6">
    <a href="{{ route('produk.index') }}" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 text-center font-medium text-gray-700 hover:bg-gray-50 transition">Kelola Produk</a>
    <a href="{{ route('member.index') }}" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 text-center font-medium text-gray-700 hover:bg-gray-50 transition">Kelola Member</a>
    <a href="{{ route('user.index') }}" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 text-center font-medium text-gray-700 hover:bg-gray-50 transition">Kelola User</a>
    <a href="{{ route('laporan') }}" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 text-center font-medium text-gray-700 hover:bg-gray-50 transition">Lihat Laporan</a>
    <a href="{{ route('laporan.ai_reorder') }}" class="bg-gradient-to-r from-purple-600 to-indigo-600 p-4 rounded-lg shadow-md text-center font-semibold text-white hover:opacity-95 transition flex items-center justify-center gap-2">
        <span>✨ AI Smart Restok</span>
    </a>
</div>
@endsection