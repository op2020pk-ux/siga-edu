# DOCUMENTACIÓN OFICIAL DEL SISTEMA: SIGA-EDU

**Manual Integral de Uso, Operación Académica y Administración**  
*Guía paso a paso para administradores, personal docente, control de estudios y estudiantes*

---

## Ficha Técnica del Sistema

| Característica | Detalle |
| :--- | :--- |
| **Nombre del Sistema** | SIGA-EDU — Gestión Académica y Administrativa |
| **Versión Documentada** | Versión 1.1.0 (Edición Institucional y Universitaria Actualizada) |
| **Modalidades Soportadas** | Escuela / Liceo / Universidad · Sector Público y Privado |
| **Módulos Integrados** | 11 Módulos Integrados (Acceso, Estudiantes, Personal, Notas, Reportes, Constancias, Carnets, Cuentas, Roles, Configuración y Desarrollador) |
| **Autor y Desarrollador** | Omar Pinto — La Victoria, Venezuela |
| **Fecha de Emisión** | Noviembre de 2026 |

---

## Descripción General

**SIGA-EDU** es una plataforma web modular diseñada para centralizar los procesos académicos, administrativos y de identificación institucional en planteles educativos y centros universitarios. Esta edición actualizada incorpora las mejoras recientes en el módulo de carga de notas y planificación de evaluaciones, la selección individual de planes de evaluación para impresión/PDF con cabecera institucional centrada, logotipo y firma de compromiso docente, además de espacios listos para insertar las capturas de pantalla de cada módulo.

---

## Mapa General de Módulos del Sistema

Una vez iniciada la sesión, el panel lateral izquierdo organiza todas las herramientas operativas de **SIGA-EDU**. La siguiente tabla resume la función principal de cada módulo disponible:

| # | Módulo en Menú | Propósito Principal |
| :-: | :--- | :--- |
| **01** | Portada e Inicio de Sesión | Pantalla de bienvenida configurable a pantalla completa y autenticación segura de usuarios. |
| **02** | Estudiantes | Gestión de expedientes estudiantiles, códigos correlativos automáticos, fotografías y ficha individual. |
| **03** | Personal y Servicio | Registro y consulta del personal docente, administrativo, obrero y de servicio institucional. |
| **04** | Cargar Notas | Carga de calificaciones, plan de evaluación por asignatura y lapso, selección de plan para PDF con logo y firma, y tipos de evaluación personalizables. |
| **05** | Avance / Boleta / Control | Consulta del rendimiento académico, generación de boletas escolares y control de estudios universitario. |
| **06** | Constancias de Estudio | Solicitud, emisión e impresión oficial de constancias de estudio con verificación institucional. |
| **07** | Carnets (Frente / Reverso) | Generación e impresión de carnets institucionales con fotografía del portador, código único y normas. |
| **08** | Aprobar Cuentas | Bandeja de revisión y activación de solicitudes de registro de nuevos usuarios en el sistema. |
| **09** | Roles y Permisos | Administración del control de acceso basado en roles (RBAC) para cada perfil de usuario. |
| **10** | Configuración | Personalización del nombre institucional, RIF/código, logo, modalidad educativa e imagen de portada. |
| **11** | Desarrollador | Ficha técnica del sistema, arquitectura, créditos de autoría y canales de contacto del creador. |

---
## Bienvenidos al SIGA-EDU

![Captura del Módulo 01 - Portada e Inicio de Sesión](capture/01_Portada_e_Inicio_de_Sesión.png)

---

## Guía Detallada Módulo por Módulo

### 01. Portada de Bienvenida e Inicio de Sesión
*Acceso seguro y presentación institucional*

El acceso a **SIGA-EDU** está diseñado en dos etapas visuales para ofrecer una presentación institucional profesional y proteger la información académica mediante credenciales individuales.

1. **Pantalla de Portada Inicial:** Al ingresar a la dirección del sistema, si la portada está habilitada en Configuración, se despliega una imagen institucional a pantalla completa. Haz clic en el botón **«Entrar al Sistema»** ubicado en la parte inferior para avanzar al formulario de acceso.
2. **Formulario de Acceso al Sistema:** En la pantalla de inicio de sesión se mantiene la imagen institucional de fondo junto al cuadro de acceso a la derecha. Introduce tu **Cédula o Correo Electrónico** y tu **Contraseña**, luego pulsa **«Iniciar Sesión»**.
3. **Solicitud de Creación de Cuenta:** Si un usuario aún no posee credenciales, puede pulsar el enlace **«Solicitar creación de cuenta»** debajo del botón de ingreso para enviar sus datos a revisión del administrador.
4. **Cierre de Sesión Seguro:** En cualquier módulo interno, utiliza el botón rojo **«Salir»** ubicado en la esquina superior derecha para cerrar la sesión de forma segura.

![Captura del Módulo 01 - Portada e Inicio de Sesión Login](capture/login.png)

---

### 02. Módulo del Dashboard
*Indicadores en tiempo real y vista principal de inicio*

Este módulo actúa como la pantalla de bienvenida tras iniciar sesión y resume en tiempo real la actividad institucional mediante tarjetas compactas en tonos pasteles suaves, con acceso directo a las acciones más frecuentes.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 02: MÓDULO DEL DASHBOARD ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

- **Estudiantes y Desglose por Sexo:** Muestra el total de matrícula registrada y detalla en tiempo real cuántos **Masculinos** y cuántas **Femeninas** hay según el campo `sexo` en la base de datos.
- **Profesores y Personal Obrero:** Presenta los conteos activos de docentes/profesores y del personal obrero (mantenimiento, limpieza y servicios), junto al total del personal.
- **Grados / Menciones, Unidades Curriculares y Calificaciones:** Resume la cantidad de grados, trayectos, carreras o menciones registradas, asignaturas activas, lapsos y calificaciones cargadas en el sistema.
- **Accesos Directos y Ubicación en el Menú:** Se ubica en la parte superior del menú lateral (encima de **Estudiantes**) y es la primera vista al ingresar al sistema, con botones rápidos como **«+ Estudiante»** y **«Cargar Notas»**.

![Captura del Módulo 02 - Dashboard](capture/dashboard.png)

---

### 03. Módulo de Estudiantes
*Expedientes estudiantiles, registro automático y edición de fichas*

Este módulo centraliza el padrón de estudiantes activos, permitiendo consultar sus expedientes, registrar nuevos ingresos con numeración automática y actualizar datos o fotografías en cualquier momento.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 02: MÓDULO DE ESTUDIANTES ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

1. **Búsqueda de Expedientes:** En la tabla superior *«Expedientes Estudiantiles»*, escribe una cédula, nombre, apellido o código de expediente en el buscador y haz clic en **«Buscar»** para filtrar los registros al instante.
2. **Registro de Nuevo Estudiante:** Completa el formulario inferior *«Registrar Nuevo Estudiante»* ingresando Cédula, Nombres, Apellidos, Grado/Año/Carrera, Sección/Cohorte, Representante, Teléfono y la Foto del Estudiante.
3. **Código de Expediente Automático:** El campo *«Código de Expediente (Automático)»* genera de manera correlativa el identificador (por ejemplo, `EXP-2026-0001`, `EXP-2026-0002`, etc.) según el orden de registro, evitando duplicados o errores manuales.
4. **Acciones Rápidas por Estudiante:** Cada fila dispone de cuatro botones de acción directa:
   * **Expediente:** Abre la ficha completa del estudiante con su fotografía.
   * **Avance:** Lleva directamente al historial de calificaciones del estudiante.
   * **Carnet:** Genera su carnet institucional listo para imprimir.
   * **Editar:** Abre el modo edición para corregir datos personales, académicos o actualizar su fotografía.

> **Recomendación sobre Fotografías Estudiantiles:** Al cargar o actualizar la foto de un estudiante (en formato `JPG`, `PNG` o `WEBP`), la imagen se vincula automáticamente tanto a su **Expediente Estudiantil** como a su **Carnet Institucional**.

![Captura del Módulo 02 - Estudiantes](capture/dashboard.png)

---

### 04. Módulo de Personal y Servicio
*Gestión del talento humano docente, administrativo y obrero*

Permite mantener organizado el registro de todo el personal que labora o presta servicio en la institución, facilitando su vinculación con roles del sistema y emisión de carnets.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 03: MÓDULO DE PERSONAL Y SERVICIO ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

* **Listado General de Personal:** Muestra el directorio activo con cédula, nombres completos, cargo o función y condición laboral.
* **Registro de Nuevo Integrante:** Permite incorporar docentes, coordinadores, personal administrativo, obrero o pasantes mediante un formulario estructurado.
* **Ficha de Perfil:** Permite visualizar la información detallada de cada trabajador y verificar su estatus dentro de la institución.

![Captura del Módulo 03 - Personal y Servicio](capture/03_Personal_y_Servicio.png)

---

### 05. Módulo de Cargar Notas y Plan de Evaluación
*Registro de calificaciones, planificación por asignatura y reporte imprimible en PDF*

Diseñado para que los docentes y el personal de control de estudios registren calificaciones, estructuren el plan de evaluación por asignatura y lapso, personalicen las formas de evaluar y generen el reporte oficial de un plan de evaluación específico listo para imprimir o guardar en PDF.

1. **Carga de Calificaciones por Estudiante:** Selecciona el Estudiante, la Asignatura / Unidad Curricular y el Lapso / Corte, ingresa la Calificación y una Observación opcional, y pulsa **«Guardar Nota en Base de Datos»** (o **«Actualizar Nota en Base de Datos»** al editar un registro existente).
2. **Plan de Evaluación por Asignatura y Lapso:** Configura cada actividad evaluativa indicando la Asignatura / Unidad Curricular, el Lapso / Corte, el Tipo de Evaluación, el Nombre / Descripción de la Evaluación, la Ponderación (% del Lapso) y la Fecha (opcional). El sistema controla que la suma porcentual del lapso no supere el 100% y permite editar o eliminar evaluaciones desde la tabla.
3. **Agregar o Cambiar Tipos de Evaluación:** Junto a la lista desplegable de *«Tipo de Evaluación»* se dispone de un campo de texto para agregar una nueva forma de evaluar o reemplazar/personalizar la seleccionada al crear o editar una evaluación. Los nuevos tipos escritos quedan disponibles en el catálogo para futuras evaluaciones.
4. **Selección de Plan para Vista e Impresión en PDF:** Se retiró el botón general de imprimir del formulario principal y se incorporó una lista desplegable independiente para escoger la *«Asignatura / Unidad Curricular»* cuyo plan deseas consultar. Al seleccionarla, se despliega la hoja del plan escogido (incluso si aún no alcanza el 100% de ponderación, mostrando el avance acumulado y lo restante) sin activar validaciones del formulario de carga.
5. **Formato del Reporte y Compromiso Docente:** Al pulsar **«Guardar / Imprimir PDF»** sobre el plan escogido, se abre una vista centrada y formal que incluye el logotipo de la institución (cargado desde Configuración), el nombre de la institución, el encabezado **«REPORTE DE PLAN DE EVALUACIÓN»**, los datos de la asignatura, profesor, nivel/trayecto y porcentaje acumulado, la fila final con la suma total de la ponderación y, al pie centrado, el espacio para la firma de compromiso del docente que elaboró el plan.
6. **Búsqueda y Gestión de Calificaciones Registradas:** En *«Últimas Calificaciones Registradas»*, utiliza el buscador por cédula o nombre o el botón **«Ver todos»** para consultar las calificaciones agrupadas por estudiante, asignatura y lapso, con opciones para editar o eliminar cada registro.

> **Novedades Aplicadas en Este Módulo:**
> * **Selector por Asignatura para PDF:** Solo se muestra e imprime el plan de evaluación de la unidad curricular escogida en el desplegable, evitando imprimir planes no deseados.
> * **Visualización en Progreso:** Permite ver e imprimir un plan aunque la ponderación acumulada sea parcial (por ejemplo, `30%` o `50%`), indicando claramente el porcentaje restante hasta el `100%`.
> * **Cabecera Centrada, Total y Firma:** Integra el logo institucional, nombre de la institución, suma total al final de la tabla y bloque de firma centrada de compromiso docente.
> * **Tipos de Evaluación Flexibles:** Combina la lista desplegable con un campo editable para incorporar nuevas formas de evaluar o modificarlas.

<p align="center">
  <img src="capture/04_Cargar_Notas.png" alt="Captura del Módulo 04 - Cargar Notas y Plan de Evaluación" width="240" />
  <img src="capture/04_Cargar_Notas_A.png" alt="Captura del Módulo 04 - Calificaciones" width="240" />
  <img src="capture/04_Cargar_Notas_B.png" alt="Captura del Módulo 04 - Registros" width="240" />
</p>

---

### 06. Módulo de Avance, Boleta y Control de Estudios
*Reportes académicos adaptables según el nivel educativo*

Este módulo consolida las calificaciones cargadas y genera vistas listas para revisión o impresión, adaptándose automáticamente a la modalidad configurada en el sistema (*Escuela/Liceo* o *Universidad*).

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 05: MÓDULO DE AVANCE, BOLETA Y CONTROL DE ESTUDIOS ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

* **Avance Académico Individual:** Presenta el resumen de asignaturas cursadas, calificaciones obtenidas, promedio general y estatus de aprobación por estudiante.
* **Boleta Escolar:** Formato estructurado para educación básica y media, con encabezado institucional, datos del estudiante, tabla de materias por lapso y observaciones.
* **Control de Estudios Universitario:** Formato orientado a educación superior con historial académico acumulado, unidades curriculares y validación de control de estudios.

| Avance, Boleta y Control | Avance, Boleta y Control (Vista A) |
| :---: | :---: |
| ![Captura del Módulo 05 - Avance, Boleta y Control de Estudios](<capture/05_Avance_Boleta_Control.png>) | ![Captura del Módulo 05 - Avance, Boleta y Control de Estudios A](<capture/05_Avance_Boleta_Control_A.png>) |

---

### 07. Módulo de Constancias de Estudio
*Emisión e impresión de documentos oficiales*

Agiliza la atención administrativa permitiendo generar constancias de estudio formales con los datos actualizados del estudiante y de la institución.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 06: MÓDULO DE CONSTANCIAS DE ESTUDIO ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

1. **Solicitud y Búsqueda del Estudiante:** Selecciona o busca al estudiante por cédula o nombre para cargar automáticamente su código de expediente, grado/carrera y sección.
2. **Generación e Impresión:** Verifica los datos en pantalla y genera la vista de impresión oficial con membrete institucional, fecha de emisión y firma/cargo de la autoridad competente.

| Constancias de Estudio | Constancias de Estudio (Vista A) |
| :---: | :---: |
| ![Captura del Módulo 06 - Constancias de Estudio](<capture/06_Constancias_de_Estudio.png>) | ![Captura del Módulo 06 - Constancias de Estudio A](<capture/06_Constancias_de_Estudio_A.png>) |
---

### 08. Módulo de Carnets (Frente y Reverso)
*Identificación institucional lista para imprimir*

Permite emitir carnets institucionales personalizados a doble cara para estudiantes, docentes, personal administrativo y pasantes.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 07: MÓDULO DE CARNETS (FRENTE Y REVERSO) ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

1. **Selección del Portador:** Escribe la cédula o nombre en el buscador superior o haz clic directamente sobre cualquiera de los botones rápidos de portadores registrados.
2. **Vista Previa Frente y Reverso:**
   * **Frente:** Muestra el logo institucional, RIF/código, fotografía del portador (o sus iniciales si aún no tiene foto cargada), cédula, condición/rol y un identificador único (`ID: CRN-...`).
   * **Reverso:** Incluye las normas institucionales, teléfono de contacto y firma de autoridad.
3. **Impresión Directa:** Haz clic en el botón **«Imprimir Carnet»** situado en la esquina superior derecha del módulo para enviar el diseño a impresora o guardarlo como PDF.

<p align="center">
  <img src="capture/07_Carnets_Frente_Reverso.png" alt="Captura del Módulo 07 - Carnets Frente y Reverso" width="380" />
  <img src="capture/07_Carnets_Frente_Reverso_A.png" alt="Captura del Módulo 07 - Carnets Frente y Reverso A" width="380" />
</p>

---

### 09. Módulo de Aprobar Cuentas
*Validación de solicitudes de acceso de nuevos usuarios*

Cuando un usuario solicita la creación de su cuenta desde la pantalla de inicio de sesión, su registro permanece en estado pendiente hasta ser autorizado por un administrador.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 08: MÓDULO DE APROBAR CUENTAS ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

* **Revisión de Solicitudes:** Lista los usuarios pendientes con su cédula, nombre completo, correo y rol solicitado.
* **Aprobación o Rechazo:** Permite activar la cuenta con un clic para habilitar su ingreso al sistema o rechazar solicitudes no autorizadas.

![Captura del Módulo 08 - Aprobar Cuentas](capture/08_Aprobar_Cuentas.png)

---

### 10. Módulo de Roles y Permisos
*Control de seguridad basado en perfiles (RBAC)*

Garantiza que cada usuario visualice y opere únicamente las funciones correspondientes a su responsabilidad dentro de la institución.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 09: MÓDULO DE ROLES y PERMISOS ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

* **Perfiles del Sistema:** Administra roles como *Administrador General*, *Docente*, *Control de Estudios*, *Administrativo* y *Estudiante*.

![Captura del Módulo 09 - Roles y Permisos](capture/09_Roles_y_Permisos.png)

---

### 11. Módulo de Configuración
*Personalización institucional y portada de inicio*

Centraliza la identidad visual y operativa de **SIGA-EDU** para adaptarlo a cualquier institución educativa o universitaria.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 10: MÓDULO DE CONFIGURACIÓN ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

* **Datos Institucionales:** Permite editar el nombre de la institución, RIF o código de plantel, dirección, teléfono, cargo de la autoridad firmante y nota del reverso del carnet.
* **Modalidad y Sector:** Permite alternar entre modo *Escuela* o *Universidad* y sector *Público* o *Privado*.
* **Logo e Imagen de Portada:** Permite subir el logotipo oficial (mostrado en el menú, reportes —incluido el Reporte de Plan de Evaluación— y carnets) y gestionar la imagen de portada de bienvenida que aparece al iniciar el sistema.

![Captura del Módulo 10 - Configuración](capture/09_Configuración.png)

---

### 12. Módulo del Desarrollador
*Información técnica, autoría y canales de soporte*

Presenta la ficha profesional del creador del sistema, las especificaciones técnicas de la plataforma y los medios directos de comunicación para soporte o mejoras.

> **[ ESPACIO RESERVADO PARA CAPTURA DE PANTALLA — MÓDULO 11: MÓDULO DEL DESARROLLADOR ]**  
> *Inserta aquí la imagen de la ventana de este módulo para acompañar la guía.*

* **Perfil y Trayectoria:** Muestra la fotografía, biografía profesional, ubicación y especialidades tecnológicas del autor del sistema (**Omar Pinto**).
* **Ficha Técnica del Sistema:** Detalla la versión instalada, stack tecnológico (`PHP 8+`, `MySQL/MariaDB`, `HTML5`, `CSS3`, `JavaScript`, `Python/Linux`) y arquitectura modular.
* **Canales de Contacto Directo:** Incluye botones de acceso rápido para enviar correo electrónico, visitar el repositorio en GitHub o comunicarse vía WhatsApp.
* **Protección de Integridad:** La edición de los datos de autoría y contacto cuenta con un acceso restringido exclusivo para el desarrollador, resguardando la integridad de los créditos del software.

![Captura del Módulo 11 - Desarrollador](capture/10_Desarrollador.png)

---

> **Soporte Técnico y Mantenimiento:** Para asistencia técnica, actualizaciones funcionales o implementación institucional de **SIGA-EDU**, consulta los canales oficiales disponibles dentro del módulo **«Desarrollador»** en el menú principal del sistema.

---

## Nota: Pasos para poner otro logo y otra portada en la otra PC

1. **Asegura permisos de escritura en las carpetas de imágenes y config**
   * **Contexto:** En la PC nueva, tras importar el proyecto y la BD.
   * En Linux/LAMPP, verifica que `public/uploads/institution/` y `config/` permitan escribir al servidor web:

     ```bash
     sudo mkdir -p /opt/lampp/htdocs/siga-edu/public/uploads/institution /opt/lampp/htdocs/siga-edu/config && sudo chmod -R 775 /opt/lampp/htdocs/siga-edu/public/uploads/institution /opt/lampp/htdocs/siga-edu/config
     ```

2. **Selecciona el nuevo logo y la nueva imagen de inicio**
   * **Contexto:** Navegador en la PC nueva (`route=settings`).
   * Entra a **Configuración**, elige el nuevo archivo en **Logo de la Institución** (o de `img_desarrollador/`) y el nuevo archivo en **Imagen de Inicio a Pantalla Completa**, marcando si quieres mostrar la portada al inicio.
   * **Verificación:** Ves la vista previa de ambas imágenes en pantalla antes de enviar el formulario.

3. **Guarda y comprueba en el login y el menú lateral**
   * **Contexto:** Botón **Guardar Configuración**.
   * Haz clic en **Guardar Configuración** y luego revisa `route=login` y la barra lateral con `Ctrl + F5`.
   * **Verificación:** Aparece el mensaje de guardado correcto y se muestran las nuevas imágenes tanto en el acceso como en el menú.