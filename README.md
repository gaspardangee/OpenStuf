# OpenStuf

Estúdio de geração de imagem e vídeo com IA (38 modelos Higgsfield), baseado no
[open-higgsfield](https://github.com/wide-trace/open-higgsfield) e adaptado para
correr em alojamento partilhado da Hostinger.

**Online:** https://jogo.gaspardange.com

## O que mudou em relação ao original

- **Exportação estática** (`output: "export"`): o Next.js gera ficheiros simples em `out/`.
- **Backend em PHP** (`public/api/`) no lugar das server actions e do Vercel Blob:
  - `key.php`: guarda a chave `id:secret` num cookie httpOnly (GET / POST / DELETE)
  - `generate.php`: envia o pedido para `https://platform.higgsfield.ai/{modelo}`
  - `status.php`: consulta em paralelo o estado de todos os pedidos em curso
  - `upload.php`: guarda imagens, vídeo e áudio em `/uploads/` e devolve o URL público
- Os erros aparecem com a mensagem real (por exemplo "API key must be id:secret")
  em vez do erro genérico #441 do React.
- A fonte Inter é servida pelo próprio site (sem Google Fonts).

## Desenvolvimento

```bash
pnpm install
pnpm build              # gera out/
cd out && php -S localhost:8080   # testa o site com o backend PHP
```

A chave vem do [Higgsfield Cloud](https://cloud.higgsfield.ai): cola-a como `KEY_ID:KEY_SECRET`.

## Publicação

O branch `hostinger` contém o conteúdo de `out/` e é o que a Hostinger publica em
jogo.gaspardange.com (ver `.hostinger.json`).

Feito por Invictius Tecnologia.
