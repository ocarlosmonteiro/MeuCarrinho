# MeuCarrinho

Aplicação de listas de compras em PHP, MySQL, HTML, CSS e JavaScript para uso local no XAMPP.

Teste o projeto em ambiente de produção por meio do link disponibilizado abaixo. Caso prefira não realizar um cadastro no sistema, você poderá utilizar as credenciais de acesso fornecidas a seguir.

Deply: https://meucarrinho.site.je/

E-mail: teste@teste.com

Senha: teste123

## Instalação no XAMPP

1. Coloque a pasta `MeuCarrinho` em `C:\xampp\htdocs`.
2. Inicie Apache e MySQL pelo painel do XAMPP.
3. Abra o phpMyAdmin em `http://localhost/phpmyadmin` e importe `schema.sql`.
4. Se seu MySQL não usa `root` sem senha, atualize `DB_USER` e `DB_PASS` em `config.php`.
5. Acesse `http://localhost/MeuCarrinho/` e crie sua conta.

Se o banco já existia antes da inclusão do orçamento, execute uma vez no phpMyAdmin:

```sql
ALTER TABLE meu_carrinho.lists ADD COLUMN budget DECIMAL(12,2) NULL DEFAULT NULL AFTER name;
```

## Administrador

Para promover a primeira conta, execute no phpMyAdmin (substitua o e-mail):

```sql
USE meu_carrinho;
UPDATE users SET is_admin = 1 WHERE email = 'seu@email.com';
```

Saia e entre novamente. O link **Administração** aparecerá no topo. Administradores podem editar nome, e-mail e permissão das contas, ou excluir uma conta junto com suas listas.

## Recursos

- Cadastro e login com senha armazenada por hash.
- Listas pessoais pendentes com inclusão, edição e exclusão de produtos.
- Total por produto (quantidade × valor unitário) e total geral.
- Finalização bloqueia futuras alterações.
- Painel administrativo protegido por permissão.
- Layout responsivo para celular e computador.
