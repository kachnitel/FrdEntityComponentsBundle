<!-- BEGIN HEADER -->
# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
<!-- END HEADER -->

## [0.1.0](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0.0.8...0.1.0) (2027-01-01)

### Bug Fixes


##### Ci

* Lower requirements and add PHP 8.5/8.6 to the matrix ([e2df34](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/e2df34d1ae47fae1843a6e12baf5af7a2e6c6b17))


---

## [0.0.8](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0.0.7...0.0.8) (2026-12-31)

### Features

* Save scalar fields on enter ([2fe74d](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/2fe74d18f2d586a62c0f8c777837dd7bb64f43ff))


---

## [0.0.7](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0.0.6...0.0.7) (2026-12-25)

### Features

* Support Live Components ^3.5 ([2c964a](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/2c964a4b04ef13086a17af29c3ae260edcd0e21f))


---

## [0.0.6](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0.0.5...0.0.6) (2026-12-12)

### Features

* Expand default fields searched in association field edit ([b6ac8f](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/b6ac8f540901e5b9a5a0e92f8eb8796d9ffd9e63))

### Bug Fixes

* Ensure visibility of collection field remove item button ([85b5ef](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/85b5ef7a18654ad1243fd4a87d91d3432c4ded73))

##### Collection-field

* Render visible remove control and let search results toggle off ([e37c93](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/e37c93ddf3dac0d6faf5b7a4bb4c681743f5dfce))

##### Tag-manager

* Render visible remove control without relying on btn-close ([5ac384](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/5ac3843a698d1cbc49f5d896bc415ce29de681f0))

##### Tests

* Risky warnings in EnumFieldTest re. JoinTableNormalizer ([108987](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/108987adf36296dfb09573ed94eb88e92f9492d7))


---

## [0.0.5](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0.0.4...0.0.5) (2026-12-10)

### Bug Fixes

* Escaping characters in _display template ([1e7b53](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/1e7b538c98afddc70e17859c2eca9c2710fb2627))

##### Field

* Load edit state on activateEditing via loadEditState() hook ([81219a](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/81219ad9469cad3b2aded82567425b7f6bbf0242))

##### Tests

* Add missing #[UsesMethod] attributes ([2ef46a](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/2ef46ac29092edbec2519c173945460d29ef9511))


---

## [0.0.4](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0.0.3...0.0.4) (2026-12-06)

### Bug Fixes

* Prevent an error displaying a collection of non-stringable ([a35576](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/a355769a1bb2228af3a198116d97bdc4b69c65b0))


---

## [0.0.3](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0.0.2...0.0.3) (2026-05-23)

### Features

* Add "formMode" to fields to keep them editable after save ([bae933](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/bae933bcdf9a2120d07e9df970409f897502913b))
* Implement JoinTableNormalizer for ManyToMany associations ([b40f2b](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/b40f2bc236a5b6e55e3a71fad1c20152b7bfb412))


---

## [0.0.2](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0.0.1...0.0.2) (2026-03-27)

### Features

* Add editable basic fields from admin-bundle ([c42aea](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/c42aeade9ed61f834f8f34fc82b13cd632e273ec))

##### DX

* Add generics to *Manager fields ([3b4295](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/3b42959e5038c29c1173204dede766f7bc9d2cb5))

##### Fields

* Use options DTO wherever multiple options are used in fields ([d21368](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/d2136815a89e6916faebdc2e283aac28653fa420))

### Bug Fixes

* Make file handler optional in AttachmentManager to allow compile in apps without one ([584310](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/584310558bbb8a653ce22ecc95114e9607d2d3fa))
* Rather than an optional File handler interface, we remove the service if not implemented in compiler pass ([8fecbc](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/8fecbca54b95724f39bdadf38ad56ba85cec36ca))
* Support entities and more in field/_display.html.twig ([b59b4d](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/b59b4d61a92ed62bdfbccb24db0dae9780b5b9cb))
* Use array config attribute in Attachment/Tag/Comments components, avoid conflict with "options" attr for select ([8a321d](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/8a321d70a2a2ad02ac4adf3bce4e76d17e26a0cf))

### Code Refactoring

* Reduce code duplication in Comment/Tag/Attachment manager components ([c15b18](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/c15b189fc2770cf118ab5e1d64d07976c5e4b0ad))
* Respect SRP in extensions ([50cc6f](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/50cc6fdcd006cae57da37d48ec04bc0e5d38e48d))
* Use DTO to configure "selectRelationship" ([ad963d](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/ad963df20766e3fd6e8012c4962e1c025c0eb8c4))

### Tests


##### Fields

* Add FieldTemplateRenderTest for parity with Admin bundle ([b3e353](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/b3e35333008606a6df6cc1bd7f8793f13dc4934b))
* Improve test coverage of field components ([9a2650](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/9a26507704f29a85daac31e98645c628abb51ba5))

### Documentation

* Update docs with current components ([7a3337](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/7a3337049f0b8015606fa5b359e066aeb3812096))


---

## [0.0.1](https://github.com/kachnitel/FrdEntityComponentsBundle/compare/0ae260f82d18bfc0de869e8ed4f77444d92a582b...0.0.1) (2026-02-08)

### Features

* Add AttachmentManager Live Component ([c5acb6](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/c5acb6d2f1168dffdb6d180f72b9a9c880fceec6))
* Add category colors to TagManager badges ([833516](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/833516ca931a51d044e986bed15c2ed12cd326be))
* Add CommentsManager component ([d269e7](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/d269e7c3ba1f6a495e59bab649917f32c9574a2f))
* Initial TagManager Live Component ([0ae260](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/0ae260f82d18bfc0de869e8ed4f77444d92a582b))
* SelectRelationship component ([e97190](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/e971905ea611d66e7ea6780c60c299bcdfdd6945))
* Support Symfony 8 ([5c3b18](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/5c3b18a4a07ccdcb8cb843fa772255d30f226a55))

### Bug Fixes

* Add missing NotFoundHttpException import ([b884c5](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/b884c5bb5b1ce605a7277892f3ee4361551d46aa))
* Bundle initialization; add tests ([bc8dd7](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/bc8dd79d9092e84315540c99e11c02b245f04a3e))
* Correct params for comment delete action ([11ebf8](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/11ebf8228b951b5ebddb0bcd354b681205a62b97))
* Explicitly register ColorConverterExtension as Twig extension ([ebe793](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/ebe793be1a79f5253fa85bb6e692365bba0c0298))
* Fix AttachmentManager submit action and add TagManager support ([5b4205](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/5b4205a4a93f4e34ce2132df825e4d0dbcb8db07))
* Fix file upload by using proper form submission ([893d40](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/893d40502249c00f72ec3eb9e0f4cd70bda4566a))
* K:Entity namespaces in components ([9c4758](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/9c4758710a56abb09581072136a586dc99bb3f1e))
* Loading placeholders ([12b16e](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/12b16eabd124da97a170aa32d13c4fdcdb1f23b9))
* Register ColorConverterExtension in bundle build() method ([d98732](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/d98732ad8da10394bdb61a5193319ce4e02423a6))
* Remove redundant attachmentClass definition ([ad64ec](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/ad64ec4f4a17cc7bf5d4d273e2b256c8fa140b11))
* Remove redundant tagClass definition ([31906b](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/31906b92f024a2a9f956b96da832ca3adc1d9281))
* Store entityId/entityClass instead of entity in AttachmentManager ([ebd7f7](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/ebd7f716053e0020b550d3ae8224467ef2aa6478))
* Store tag IDs instead of objects in LiveProp ([1d1f12](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/1d1f126c79a275022ffcff0169bc4758843fb35b))
* Use correct LiveComponent files modifier syntax ([0fe194](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/0fe1941cb788f084c281f59b7bdb50617bc1d465))
* Use legacy getTypes() API from PropertyInfo ([d9cf67](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/d9cf674a1a0563d0d416287cc4a4921d85739ab0))
* Use released kachnitel/color-converter ([a25f43](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/a25f43c2c10ffd8d555890458e300d7627aa0b52))
* Wrong file upload param ([5bd16c](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/5bd16ca5db3717896860461cc911c8d93c840114))

##### Test

* Update TagManagerTest to use IDs ([d3cf1c](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/d3cf1c01e2a8ffa704429500ab2528435324b31b))

##### Tests

* Avoid `Test code or tested code did not remove its own exception handlers` warning ([faac12](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/faac122bb78660a9a7d63fa54e02018af71f4671))

### Code Refactoring

* Extract color conversion logic to frd/color-converter library ([03a7d8](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/03a7d88ce7a6ea029d255bc1154cee4e885f1ec8))
* Move into Kachnitel namespace ([acb082](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/acb082d4d62873e549d78a8b0f18171273c5f4d3))
* Simplify AttachmentManager layout to match original design ([45015c](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/45015ce55fe827e1bfea2f60d38da0138d89d87d))

### Tests

* Add ColorConverterExtension tests ([95a712](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/95a7128baba4c813419e2758dc6d79ce9e8c9f66))
* Add CommentsManager tests and improve test infrastructure ([865e12](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/865e12b8629a6fbc5eeaf6d40176de4bd82f0596))

### Documentation

* Correct namespace ([fd1dc4](https://github.com/kachnitel/FrdEntityComponentsBundle/commit/fd1dc412cee2260755fd2359999b7c8e9a1f9102))


---

