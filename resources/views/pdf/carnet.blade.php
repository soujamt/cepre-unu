<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <title>Carnet CEPRE-UNU</title>
    <style>
        @page { margin: 22px 24px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10.5px; color: #111; }
@include('pdf.partials.carnet-estilos')
        .salto { page-break-after: always; }
    </style>
</head>
<body>
    @foreach ($carnets as $carnet)
        @include('pdf.partials.carnet', ['carnet' => $carnet])
        @if (! $loop->last)
            <div class="salto"></div>
        @endif
    @endforeach
</body>
</html>
