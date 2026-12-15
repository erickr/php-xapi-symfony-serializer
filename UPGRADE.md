UPGRADE
=======

Upgrading from 3.x to 4.0
-------------------------

Code that only serializes and deserializes through the `SerializerFactory`,
`Serializer::createSerializer()` or the `php-xapi/client` package does not need
to be changed. The generated JSON is the same as before.

* Support for PHP < 8.0 has been dropped.

* Native parameter and return types have been added to all normalizer methods.
  If you extend `Normalizer` or `FilterNullValueNormalizer`, the signatures of
  overridden methods must be compatible.

  Before:

  ```php
  public function setSerializer(SerializerInterface $serializer)
  ```

  After:

  ```php
  public function setSerializer(SerializerInterface $serializer): void
  ```

  To run on Symfony 7, subclasses of `Normalizer` must also declare the native
  types required by Symfony's `NormalizerInterface` and `DenormalizerInterface`,
  and implement `getSupportedTypes()`.

  Passing an argument of the wrong type to a normalizer (for example `null` as
  the class name) now throws a `TypeError`.

* Normalizers return an empty `\ArrayObject` instead of an empty `\stdClass` for
  empty `Context`, `ContextActivities`, `Definition`, `Extensions`, and `Result`
  objects. This only affects code that calls `normalize()` and inspects the
  result.

  Before:

  ```php
  $serializer->normalize(new Context()) instanceof \stdClass; // true
  ```

  After:

  ```php
  $serializer->normalize(new Context()) instanceof \ArrayObject; // true
  ```

  Encoding the result as JSON still gives `{}`. Non-empty objects are still
  normalized to arrays.

Upgrading from 1.x to 2.0
-------------------------

Added support for deserializing raw attachment contents. In order to achieve this
an optional `$attachments` argument has been added to the `deserializeStatement()`
and `deserializeStatements()` methods of the `StatementSerializer` class as well
as to the `StatementResultSerializer::deserializeStatementResult()`.

When being passed, this argument must be an array mapping SHA-2 hashes to an
array which in turn maps the `type` and `content` keys to the attachment's
content type and raw content data respectively.
