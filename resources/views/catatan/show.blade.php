@extends('layouts.app')

@section('title', $catatan->judul)

@section('content')
<div class="card">
    <div class="card-header">
        <h4 class="mb-1">{{ $catatan->judul }}</h4>
        <p class="text-muted mb-0">Dibuat pada: {{ $catatan->created_at->translatedFormat('d F Y \p\u\k\u\l H.i') }}</p>
        @if($catatan->is_archived)
            <span class="badge bg-secondary mt-2">Diarsipkan</span>
        @endif
        @if($catatan->lampiran)
            <span class="badge bg-info mt-2">Ada lampiran</span>
        @endif
    </div>

    <div class="card-body">
        <p class="card-text">{!! nl2br(e($catatan->isi)) !!}</p>

        @if($catatan->lampiran)
            <hr>
            <p class="mb-0">
                <i class="fas fa-paperclip"></i> Lampiran:
                <a href="{{ asset('storage/lampiran/' . $catatan->lampiran) }}" target="_blank">{{ $catatan->lampiran }}</a>
            </p>
        @endif
    </div>

    <div class="card-footer text-end">
        <a href="/catatan" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>

        @if($catatan->is_archived)
            <form action="/catatan/{{ $catatan->id }}/unarchive" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-undo"></i> Pulihkan
                </button>
            </form>
        @else
            <form action="/catatan/{{ $catatan->id }}/archive" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-secondary"
                        onclick="return confirm('Arsipkan catatan ini?')">
                    <i class="fas fa-archive"></i> Arsipkan
                </button>
            </form>
        @endif

        <a href="/catatan/{{ $catatan->id }}/edit" class="btn btn-warning">
            <i class="fas fa-edit"></i> Edit
        </a>

        <button type="button" class="btn btn-danger"
                onclick="bukaModalHapus('/catatan/{{ $catatan->id }}', '{{ addslashes($catatan->judul) }}')">
            <i class="fas fa-trash"></i> Hapus
        </button>
    </div>
</div>
@endsection
