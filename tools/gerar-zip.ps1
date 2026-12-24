# Gera o ZIP oficial a partir do que está gravado no git. Uso: powershell -File tools\gerar-zip.ps1 [-Destino pasta] [-Ref v2.11.0]
param([string]$Destino = (Join-Path $PSScriptRoot '..\..\instaladores'), [string]$Ref = 'HEAD')
$ErrorActionPreference = 'Stop'
$slug = 'ml-media-master'
$raiz = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$principal = (git -C $raiz show "${Ref}:$slug/$slug.php") -join "`n"
$versao = [regex]::Match($principal, '(?m)^ \* Version:\s+(\S+)').Groups[1].Value
if ($principal -notmatch "const VERSION = '$([regex]::Escape($versao))'") { throw 'Versão do cabeçalho diferente da constante.' }
if (-not (((git -C $raiz show "${Ref}:$slug/readme.txt") -join "`n") -match "(?m)^Stable tag: $([regex]::Escape($versao))$")) { throw 'Stable tag diferente.' }
New-Item -ItemType Directory -Force $Destino | Out-Null
$zip = Join-Path (Resolve-Path $Destino).Path "$slug-v$versao.zip"
git -C $raiz -c core.autocrlf=false archive --format=zip -9 --mtime="$(git -C $raiz log -1 --format=%cI $Ref)" --prefix=$slug/ -o $zip "${Ref}:$slug"
if ($LASTEXITCODE) { throw 'Falha ao gerar o ZIP.' }
"$zip"
(Get-FileHash $zip -Algorithm SHA256).Hash.ToLower()
