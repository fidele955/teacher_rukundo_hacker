USE future_king_db;

INSERT INTO subjects (name, description)
SELECT 'React.js', 'Modern component-based front-end development with React.'
WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE name='React.js');

INSERT INTO subjects (name, description)
SELECT 'PHP', 'Server-side PHP programming and secure web application development.'
WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE name='PHP');

INSERT INTO subjects (name, description)
SELECT 'Mobile Application Development', 'Mobile app concepts, UI, data, and application lifecycle.'
WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE name='Mobile Application Development');

INSERT INTO subjects (name, description)
SELECT 'JavaScript', 'Core JavaScript language, browser APIs, and modern ES features.'
WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE name='JavaScript');

INSERT INTO subjects (name, description)
SELECT 'HTML and CSS', 'Semantic HTML, responsive layouts, and CSS styling.'
WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE name='HTML and CSS');

INSERT INTO subjects (name, description)
SELECT 'MySQL', 'Relational database design, SQL queries, and data integrity.'
WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE name='MySQL');

INSERT INTO subjects (name, description)
SELECT 'Python', 'Python fundamentals, control flow, functions, and collections.'
WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE name='Python');

INSERT INTO courses (subject_id,title,description,status,created_by)
SELECT s.id,'React.js Fundamentals','Build interfaces with components, props, state and hooks.','published',1
FROM subjects s
WHERE s.name='React.js'
AND NOT EXISTS (SELECT 1 FROM courses c WHERE c.title='React.js Fundamentals');

INSERT INTO courses (subject_id,title,description,status,created_by)
SELECT s.id,'PHP Web Development','Create secure dynamic PHP applications with MySQL.','published',1
FROM subjects s
WHERE s.name='PHP'
AND NOT EXISTS (SELECT 1 FROM courses c WHERE c.title='PHP Web Development');

INSERT INTO courses (subject_id,title,description,status,created_by)
SELECT s.id,'Mobile Application Development','Learn mobile UI, navigation, state and device integration.','published',1
FROM subjects s
WHERE s.name='Mobile Application Development'
AND NOT EXISTS (SELECT 1 FROM courses c WHERE c.title='Mobile Application Development');

INSERT INTO courses (subject_id,title,description,status,created_by)
SELECT s.id,'JavaScript Essentials','Practice modern JavaScript and asynchronous programming.','published',1
FROM subjects s
WHERE s.name='JavaScript'
AND NOT EXISTS (SELECT 1 FROM courses c WHERE c.title='JavaScript Essentials');

INSERT INTO courses (subject_id,title,description,status,created_by)
SELECT s.id,'HTML and CSS Foundations','Create accessible, responsive and well-styled pages.','published',1
FROM subjects s
WHERE s.name='HTML and CSS'
AND NOT EXISTS (SELECT 1 FROM courses c WHERE c.title='HTML and CSS Foundations');

INSERT INTO courses (subject_id,title,description,status,created_by)
SELECT s.id,'MySQL Database Fundamentals','Design tables and write practical SQL statements.','published',1
FROM subjects s
WHERE s.name='MySQL'
AND NOT EXISTS (SELECT 1 FROM courses c WHERE c.title='MySQL Database Fundamentals');

INSERT INTO courses (subject_id,title,description,status,created_by)
SELECT s.id,'Python Programming Basics','Learn Python syntax, functions and data structures.','published',1
FROM subjects s
WHERE s.name='Python'
AND NOT EXISTS (SELECT 1 FROM courses c WHERE c.title='Python Programming Basics');

INSERT INTO exams (course_id,title,instructions,duration_minutes,start_at,end_at,passing_marks,status,created_by)
SELECT c.id,'React.js Knowledge Check','Answer all questions. This exam is intended for student practice.',30,NULL,NULL,50,'published',1
FROM courses c WHERE c.title='React.js Fundamentals'
AND NOT EXISTS (SELECT 1 FROM exams e WHERE e.title='React.js Knowledge Check');

INSERT INTO exams (course_id,title,instructions,duration_minutes,start_at,end_at,passing_marks,status,created_by)
SELECT c.id,'PHP Fundamentals Exam','Answer all questions about PHP syntax and secure development.',30,NULL,NULL,50,'published',1
FROM courses c WHERE c.title='PHP Web Development'
AND NOT EXISTS (SELECT 1 FROM exams e WHERE e.title='PHP Fundamentals Exam');

INSERT INTO exams (course_id,title,instructions,duration_minutes,start_at,end_at,passing_marks,status,created_by)
SELECT c.id,'Mobile App Development Quiz','Answer questions about mobile applications and interfaces.',30,NULL,NULL,50,'published',1
FROM courses c WHERE c.title='Mobile Application Development'
AND NOT EXISTS (SELECT 1 FROM exams e WHERE e.title='Mobile App Development Quiz');

INSERT INTO exams (course_id,title,instructions,duration_minutes,start_at,end_at,passing_marks,status,created_by)
SELECT c.id,'JavaScript Core Quiz','Test your understanding of JavaScript fundamentals.',30,NULL,NULL,50,'published',1
FROM courses c WHERE c.title='JavaScript Essentials'
AND NOT EXISTS (SELECT 1 FROM exams e WHERE e.title='JavaScript Core Quiz');

INSERT INTO exams (course_id,title,instructions,duration_minutes,start_at,end_at,passing_marks,status,created_by)
SELECT c.id,'HTML and CSS Assessment','Test semantic markup and responsive CSS knowledge.',30,NULL,NULL,50,'published',1
FROM courses c WHERE c.title='HTML and CSS Foundations'
AND NOT EXISTS (SELECT 1 FROM exams e WHERE e.title='HTML and CSS Assessment');

INSERT INTO exams (course_id,title,instructions,duration_minutes,start_at,end_at,passing_marks,status,created_by)
SELECT c.id,'MySQL Knowledge Check','Answer questions about SQL and relational databases.',30,NULL,NULL,50,'published',1
FROM courses c WHERE c.title='MySQL Database Fundamentals'
AND NOT EXISTS (SELECT 1 FROM exams e WHERE e.title='MySQL Knowledge Check');

INSERT INTO exams (course_id,title,instructions,duration_minutes,start_at,end_at,passing_marks,status,created_by)
SELECT c.id,'Python Basics Exam','Test your understanding of Python fundamentals.',30,NULL,NULL,50,'published',1
FROM courses c WHERE c.title='Python Programming Basics'
AND NOT EXISTS (SELECT 1 FROM exams e WHERE e.title='Python Basics Exam');

DELIMITER //
DROP PROCEDURE IF EXISTS seed_mcq//
CREATE PROCEDURE seed_mcq(
  IN p_exam_title VARCHAR(180),
  IN p_question_text TEXT,
  IN option_a VARCHAR(255),
  IN option_b VARCHAR(255),
  IN option_c VARCHAR(255),
  IN option_d VARCHAR(255),
  IN correct_index TINYINT
)
BEGIN
  DECLARE exam_id INT UNSIGNED;
  DECLARE question_id INT UNSIGNED;
  SELECT id INTO exam_id FROM exams WHERE title=p_exam_title LIMIT 1;
  IF exam_id IS NOT NULL THEN
    INSERT INTO questions (exam_id,question_text,question_type,marks,sort_order)
    SELECT exam_id,p_question_text,'multiple_choice',1,
      COALESCE((SELECT MAX(q.sort_order)+1 FROM questions q WHERE q.exam_id=exam_id),0)
    WHERE NOT EXISTS (
      SELECT 1 FROM questions q WHERE q.exam_id=exam_id AND q.question_text=p_question_text
    );
    SELECT q.id INTO question_id FROM questions q
    WHERE q.exam_id=exam_id AND q.question_text=p_question_text LIMIT 1;
    IF NOT EXISTS (SELECT 1 FROM options o WHERE o.question_id=question_id) THEN
      INSERT INTO options (question_id,option_text,is_correct,sort_order) VALUES
      (question_id,option_a,correct_index=0,0),
      (question_id,option_b,correct_index=1,1),
      (question_id,option_c,correct_index=2,2),
      (question_id,option_d,correct_index=3,3);
    END IF;
  END IF;
END//
DELIMITER ;

CALL seed_mcq('React.js Knowledge Check','What is a React component?','A database','A reusable piece of UI','A PHP server','A CSS selector',1);
CALL seed_mcq('React.js Knowledge Check','Which hook manages local state in a React function component?','useState','useFetch','useRouter','useSelector',0);
CALL seed_mcq('React.js Knowledge Check','How are values passed from a parent component to a child?','Cookies','Props','Sessions','SQL joins',1);
CALL seed_mcq('React.js Knowledge Check','Which syntax creates a React element?','JSX','PHP include','SQL SELECT','CSS grid',0);
CALL seed_mcq('React.js Knowledge Check','Which hook runs side effects after rendering?','useEffect','useState','useMemo','useRef',0);

CALL seed_mcq('PHP Fundamentals Exam','Which function verifies a password against a stored hash?','password_verify','md5','crypt_compare','verify_password',0);
CALL seed_mcq('PHP Fundamentals Exam','Which PDO feature helps prevent SQL injection?','String concatenation','Prepared statements','Client cookies','HTML escaping',1);
CALL seed_mcq('PHP Fundamentals Exam','Which superglobal contains submitted POST form data?','$_SESSION','$_POST','$_SERVER','$_COOKIE',1);
CALL seed_mcq('PHP Fundamentals Exam','Which PHP function safely outputs HTML text?','echo','print','htmlspecialchars','var_dump',2);
CALL seed_mcq('PHP Fundamentals Exam','Where should database credentials generally be stored?','In public JavaScript','In the HTML source','Outside public source directories','Inside CSS',2);

CALL seed_mcq('Mobile App Development Quiz','What is a mobile app user interface?','A database engine','Visual screens and controls','A web server only','An operating system kernel',1);
CALL seed_mcq('Mobile App Development Quiz','Which layer commonly stores app settings and user data?','Data layer','Markup table','HTML head','DNS cache',0);
CALL seed_mcq('Mobile App Development Quiz','What does responsive mobile UI adapt to?','Only printer size','Screen size and orientation','Server CPU only','Database port',1);
CALL seed_mcq('Mobile App Development Quiz','Which permission should be requested only when needed?','Camera','CSS permission','HTML permission','PHP permission',0);
CALL seed_mcq('Mobile App Development Quiz','Which practice improves offline mobile access?','Caching essential data','Deleting all local data','Blocking network checks','Removing navigation',0);

CALL seed_mcq('JavaScript Core Quiz','Which keyword declares a block-scoped variable?','var','let','define','static',1);
CALL seed_mcq('JavaScript Core Quiz','Which operator compares value and type?','==','===','!=','=',1);
CALL seed_mcq('JavaScript Core Quiz','Which method runs a callback for every array item?','map','document','alert','setTimeout',0);
CALL seed_mcq('JavaScript Core Quiz','Which feature handles asynchronous operations?','Promise','Float','Table','Margin',0);
CALL seed_mcq('JavaScript Core Quiz','Which object represents the browser document?','window','document','screen','navigator',1);

CALL seed_mcq('HTML and CSS Assessment','Which element represents the main page content?','header','main','aside','nav',1);
CALL seed_mcq('HTML and CSS Assessment','Which CSS unit scales relative to the viewport width?','vw','em','pt','cm',0);
CALL seed_mcq('HTML and CSS Assessment','Which CSS layout creates flexible one-dimensional layouts?','Flexbox','Float table','SQL join','Canvas',0);
CALL seed_mcq('HTML and CSS Assessment','Which HTML attribute provides alternative text for an image?','title','alt','src','role',1);
CALL seed_mcq('HTML and CSS Assessment','Which CSS property controls element spacing outside a border?','padding','margin','border-radius','color',1);

CALL seed_mcq('MySQL Knowledge Check','Which SQL statement retrieves records?','INSERT','SELECT','UPDATE','DELETE',1);
CALL seed_mcq('MySQL Knowledge Check','Which constraint uniquely identifies a table row?','Primary key','WHERE clause','Index only','DEFAULT',0);
CALL seed_mcq('MySQL Knowledge Check','Which SQL clause filters grouped data?','WHERE','HAVING','ORDER BY','LIMIT',1);
CALL seed_mcq('MySQL Knowledge Check','Which relationship connects foreign key values to primary key values?','Referential integrity','CSS cascade','Browser cache','Password hash',0);
CALL seed_mcq('MySQL Knowledge Check','Which command adds a new record?','INSERT','CREATE','ALTER','DROP',0);

CALL seed_mcq('Python Basics Exam','Which keyword begins a function definition in Python?','func','function','def','method',2);
CALL seed_mcq('Python Basics Exam','Which data structure stores ordered key-value pairs?','list','dictionary','tuple','set',1);
CALL seed_mcq('Python Basics Exam','Which value represents false in Python?','0','False','null','None',1);
CALL seed_mcq('Python Basics Exam','Which loop iterates over a sequence?','while','for','switch','repeat',1);
CALL seed_mcq('Python Basics Exam','Which syntax begins a Python comment?','#','//','<!--','--',0);

CALL seed_mcq('React.js Knowledge Check','Why should list elements have a stable key prop?','To help React identify items between renders','To encrypt the list','To add CSS automatically','To create a database key',0);
CALL seed_mcq('React.js Knowledge Check','What is the usual direction of data flow in React?','Child to parent only','Parent to child through props','Database to CSS','Browser to server only',1);
CALL seed_mcq('React.js Knowledge Check','What does a controlled input use to determine its displayed value?','React state','A CSS class','A URL fragment','A database index',0);
CALL seed_mcq('React.js Knowledge Check','What should a React component return to display nothing?','undefined always','null','A CSS rule','An SQL query',1);
CALL seed_mcq('React.js Knowledge Check','When does an effect with an empty dependency array normally run?','After the component first mounts','Before every keystroke','Only after a network error','When CSS changes',0);

CALL seed_mcq('PHP Fundamentals Exam','Which operator provides a fallback when a value is unset or null?','??','=>','::','<>',0);
CALL seed_mcq('PHP Fundamentals Exam','Which syntax starts a PHP variable name?','$','@','#','%',0);
CALL seed_mcq('PHP Fundamentals Exam','What does the === operator compare?','Only string length','Value and type','Only variable names','Database rows',1);
CALL seed_mcq('PHP Fundamentals Exam','Which function starts or resumes a PHP session?','session_start','session_open','start_cookie','begin_session_file',0);
CALL seed_mcq('PHP Fundamentals Exam','Which structure is commonly used to handle an exception?','try/catch','if/else only','foreach','switch/case only',0);

CALL seed_mcq('Mobile App Development Quiz','What is an app lifecycle?','The stages an app passes through while running','A list of CSS selectors','A database backup schedule','A mobile screen size',0);
CALL seed_mcq('Mobile App Development Quiz','Why should mobile layouts support different screen sizes?','Devices have different display dimensions','It makes passwords longer','It removes the need for testing','It disables app navigation',0);
CALL seed_mcq('Mobile App Development Quiz','Which format is commonly used for data exchanged with web APIs?','JSON','BMP','MP3','EXE',0);
CALL seed_mcq('Mobile App Development Quiz','Where should sensitive authentication tokens be stored on a device?','Secure platform storage','A public image folder','A screen title','A plain log file',0);
CALL seed_mcq('Mobile App Development Quiz','What is a common purpose of app navigation?','Move between screens or features','Compile database tables','Change device hardware','Replace application testing',0);

CALL seed_mcq('JavaScript Core Quiz','Which keyword declares a binding that should not be reassigned?','const','varname','fixed','finalize',0);
CALL seed_mcq('JavaScript Core Quiz','Which syntax creates an arrow function?','(x) => x * 2','function => x','arrow(x): x','x -> function',0);
CALL seed_mcq('JavaScript Core Quiz','Which method registers a browser event handler?','addEventListener','addStyleRule','listenSQL','onDatabase',0);
CALL seed_mcq('JavaScript Core Quiz','Which method converts valid JSON text into a JavaScript value?','JSON.parse','JSON.stringify','JSON.encodeText','parse.HTML',0);
CALL seed_mcq('JavaScript Core Quiz','What does await do inside an async function?','Waits for a promise to settle','Creates a CSS animation','Stops the browser permanently','Converts an array to HTML',0);

CALL seed_mcq('HTML and CSS Assessment','Which element is best suited for a page navigation section?','nav','span','footer only','canvas',0);
CALL seed_mcq('HTML and CSS Assessment','What does a CSS media query help create?','Styles adapted to device or viewport conditions','Database constraints','HTML form submissions','Image file metadata',0);
CALL seed_mcq('HTML and CSS Assessment','In the CSS box model, what lies between content and border?','Padding','Outline text','Viewport','Selector',0);
CALL seed_mcq('HTML and CSS Assessment','Which element should be associated with a form control for its accessible name?','label','i','small','script',0);
CALL seed_mcq('HTML and CSS Assessment','What determines which of two competing CSS declarations wins, all else equal?','Cascade priority and specificity','HTML file size only','Image dimensions','The number of page links',0);

CALL seed_mcq('MySQL Knowledge Check','Which clause filters rows before grouping?','WHERE','HAVING','GROUP BY','AS',0);
CALL seed_mcq('MySQL Knowledge Check','What does a foreign key help enforce?','A relationship to a referenced table row','A page color','A user password policy','A browser session timeout',0);
CALL seed_mcq('MySQL Knowledge Check','What is a common purpose of a database index?','Speed up certain lookups','Encrypt every column automatically','Replace primary keys','Prevent all duplicate data',0);
CALL seed_mcq('MySQL Knowledge Check','Which command changes existing row values?','UPDATE','INSERT','CREATE','DESCRIBE',0);
CALL seed_mcq('MySQL Knowledge Check','What does a transaction help group together?','Database operations that should succeed or fail as a unit','CSS declarations','Browser tabs','PHP templates',0);

CALL seed_mcq('Python Basics Exam','Which list method adds an item to the end of a list?','append','insertSQL','push_back','extend_one',0);
CALL seed_mcq('Python Basics Exam','What values does range(3) produce when iterated?','0, 1, 2','1, 2, 3','0, 1, 2, 3','3 only',0);
CALL seed_mcq('Python Basics Exam','How does Python indicate a code block?','Indentation','Curly braces only','HTML tags','Semicolons at every line',0);
CALL seed_mcq('Python Basics Exam','Which keywords are used to handle an exception?','try and except','check and catch','if and error','begin and rescue',0);
CALL seed_mcq('Python Basics Exam','What is pip commonly used for?','Installing Python packages','Styling web pages','Starting MySQL transactions','Creating HTML elements',0);

DROP PROCEDURE seed_mcq;
