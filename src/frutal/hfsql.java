import com.pcsoft.hfsql.*;

public class Main {
    public static void main(String[] args) {
        try {
            // Inicializa el motor HFSQL
            HFSQL.initialize();

            // Conexión a HFSQL Classic en carpeta local:
            String path = "C:\Users\PANDA\Documents\GitHub\Frutal\datos\FrutalRespaldo";

            HFSQLConnection con = new HFSQLConnection();
            con.setType(HFSQLConnection.Type.CLASSIC);
            con.setDatabaseDirectory(path);

            boolean ok = con.connect();

            if (!ok) {
                System.out.println("Error conectando: " + con.getLastError());
                return;
            }

            System.out.println("Conectado a HFSQL!");

            // Query de prueba
            HFSQLQuery q = new HFSQLQuery(con, "SELECT * FROM MiTabla");
            HFSQLCursor cur = q.executeSelect();

            while (cur.next()) {
                System.out.println(cur.getString("Campo1"));
            }

            con.disconnect();

        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
